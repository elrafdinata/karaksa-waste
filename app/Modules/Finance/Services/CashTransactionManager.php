<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FinanceCategory;
use App\Modules\Finance\Models\FundSource;
use App\Modules\Finance\Models\FundUsage;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transaksi kas manual (Spesifikasi 17.12, keputusan 1 dan 2):
 * - semua transaksi manual wajib disetujui orang lain (maker-checker; ambang nominal masih TBD);
 * - kas hanya berubah saat disetujui; saldo rekening tidak boleh negatif;
 * - transaksi yang sudah masuk kas tidak dihapus; koreksi lewat reversal beralasan.
 */
class CashTransactionManager
{
    public function __construct(
        private CodeSequence $codes,
        private CashLedger $ledger,
        private AuditLogger $audit,
        private PeriodGuard $periods,
        private \App\Modules\Notifications\Services\Notifier $notifier,
    ) {
    }

    /** @param array{cash_account_id: int, category_id: int, amount: string|float, occurred_on: string, description: string, counterparty?: ?string, payment_reference?: ?string} $data */
    public function request(User $actor, array $data, string $key): CashTransaction
    {
        $result = $this->performRequest($actor, $data, $key);

        if ($result->wasRecentlyCreated) {
            $this->notifier->toPermission('finance.approve', 'finance', __('Transaksi kas :code menunggu persetujuan', ['code' => $result->transaction_code]), [
                'body' => $result->description.' · Rp '.number_format((float) $result->amount, 0, ',', '.'), 'url' => route('finance.transactions.index', [], false),
                'exclude' => $actor, 'group_key' => 'cash-pending', 'source_type' => 'cash_transaction', 'source_id' => $result->id,
            ]);
        }

        return $result;
    }

    private function performRequest(User $actor, array $data, string $key): CashTransaction
    {
        if ($existing = CashTransaction::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $data, $key) {
                $this->periods->assertOpen($data['occurred_on']);

                $account = CashAccount::findOrFail($data['cash_account_id']);
                $category = FinanceCategory::findOrFail($data['category_id']);

                if (! $account->is_active) {
                    $this->fail(__('Rekening kas tidak aktif.'));
                }

                if (! $category->is_active) {
                    $this->fail(__('Kategori tidak aktif.'));
                }

                if ($category->is_system) {
                    $this->fail(__('Kategori sistem hanya dipakai lewat tombol Catat ke kas.'));
                }

                $cents = $this->ledger->toCents($data['amount']);

                if ($cents <= 0) {
                    $this->fail(__('Nilai transaksi harus lebih dari nol.'));
                }

                $transaction = CashTransaction::create([
                    'transaction_code' => $this->codes->next('TRX', 6),
                    'cash_account_id' => $account->id,
                    'category_id' => $category->id,
                    'direction' => $category->direction,
                    'amount' => $this->ledger->fromCents($cents),
                    'occurred_on' => $data['occurred_on'],
                    'description' => $data['description'],
                    'counterparty' => $data['counterparty'] ?? null,
                    'payment_reference' => $data['payment_reference'] ?? null,
                    'status' => 'pending',
                    'idempotency_key' => $key,
                    'created_by' => $actor->id,
                ]);

                $this->audit->record('cash_transaction.requested', 'finance', [
                    'actor' => $actor,
                    'entity_type' => 'cash_transaction',
                    'entity_id' => $transaction->id,
                    'after' => $this->snapshot($transaction),
                ]);

                return $transaction;
            });
        } catch (UniqueConstraintViolationException) {
            return CashTransaction::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function approve(User $actor, CashTransaction $transaction): CashTransaction
    {
        $result = $this->performApprove($actor, $transaction);

        $this->tell($result->created_by, $actor, $result, __('Transaksi kas :code disetujui', ['code' => $result->transaction_code]));

        return $result;
    }

    private function performApprove(User $actor, CashTransaction $transaction): CashTransaction
    {
        return DB::transaction(function () use ($actor, $transaction) {
            $transaction = $this->lock($transaction);

            if ($transaction->status !== 'pending') {
                $this->fail(__('Hanya transaksi yang menunggu persetujuan yang dapat disetujui.'));
            }

            if ((int) $transaction->created_by === (int) $actor->id) {
                $this->fail(__('Pembuat transaksi tidak dapat menyetujui transaksinya sendiri.'));
            }

            $this->periods->assertOpen($transaction->occurred_on);

            $account = CashAccount::findOrFail($transaction->cash_account_id);

            if (! $account->is_active) {
                $this->fail(__('Rekening kas tidak aktif.'));
            }

            $before = $this->snapshot($transaction);

            // Melempar ValidationException (rollback) bila saldo kas tidak cukup untuk kas keluar.
            $entry = $this->ledger->post($account, $transaction, 'posting', $transaction->direction, $transaction->amount, $actor);

            $transaction->fill([
                'status' => 'posted',
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'posted_at' => now(),
            ])->save();

            $after = $this->snapshot($transaction->refresh());
            $after['balance_after'] = (string) $entry->balance_after;

            $this->audit->record('cash_transaction.approved', 'finance', [
                'actor' => $actor,
                'entity_type' => 'cash_transaction',
                'entity_id' => $transaction->id,
                'before' => $before,
                'after' => $after,
            ]);

            return $transaction;
        });
    }

    public function reject(User $actor, CashTransaction $transaction, string $reason): CashTransaction
    {
        $result = $this->performReject($actor, $transaction, $reason);

        $this->tell($result->created_by, $actor, $result, __('Transaksi kas :code ditolak', ['code' => $result->transaction_code]), $reason, 'warning');

        return $result;
    }

    private function performReject(User $actor, CashTransaction $transaction, string $reason): CashTransaction
    {
        return $this->close($actor, $transaction, $reason, 'rejected', 'cash_transaction.rejected',
            __('Hanya transaksi yang menunggu persetujuan yang dapat ditolak.'));
    }

    public function cancel(User $actor, CashTransaction $transaction, string $reason): CashTransaction
    {
        return $this->close($actor, $transaction, $reason, 'cancelled', 'cash_transaction.cancelled',
            __('Hanya transaksi yang menunggu persetujuan yang dapat dibatalkan.'));
    }

    /** Reversal: menulis baris pembalik di buku kas; transaksi asal tetap ada. */
    public function reverse(User $actor, CashTransaction $transaction, string $reason): CashTransaction
    {
        return DB::transaction(function () use ($actor, $transaction, $reason) {
            $transaction = $this->lock($transaction);

            if ($transaction->status !== 'posted') {
                $this->fail(__('Hanya transaksi yang sudah masuk kas yang dapat di-reversal.'));
            }

            $this->periods->assertOpen($transaction->occurred_on);

            if (FundUsage::where('cash_transaction_id', $transaction->id)->where('status', 'recorded')->exists()) {
                $this->fail(__('Transaksi ini dipakai sebagai penggunaan dana. Batalkan penggunaannya dahulu.'));
            }

            if ($transaction->source_type === 'partner_support'
                && FundSource::where('partner_support_id', $transaction->source_id)->where('status', 'active')->exists()) {
                $this->fail(__('Dukungan ini sudah menjadi sumber dana. Batalkan sumber dananya dahulu di menu Dana.'));
            }

            // Urutan kunci: transaksi, sumber, rekening (sama dengan CashLinker agar tidak saling tunggu).
            $source = null;

            if ($transaction->source_type !== null && isset(CashLinker::MODELS[$transaction->source_type])) {
                $source = CashLinker::MODELS[$transaction->source_type]::whereKey($transaction->source_id)->lockForUpdate()->first();
            }

            $account = CashAccount::findOrFail($transaction->cash_account_id);
            $before = $this->snapshot($transaction);
            $opposite = $transaction->direction === 'in' ? 'out' : 'in';

            // Melempar ValidationException (rollback) bila reversal membuat saldo kas negatif.
            $entry = $this->ledger->post($account, $transaction, 'reversal', $opposite, $transaction->amount, $actor, $reason);

            $transaction->fill([
                'status' => 'reversed',
                'reverse_reason' => $reason,
                'reversed_by' => $actor->id,
                'reversed_at' => now(),
            ])->save();

            // Lepaskan tautan sumber supaya dapat dicatat ulang (riwayat tetap ada di transaksi ini).
            if ($source && (int) $source->cash_transaction_id === (int) $transaction->id) {
                $source->update(['cash_transaction_id' => null]);
            }

            $after = $this->snapshot($transaction->refresh());
            $after['balance_after'] = (string) $entry->balance_after;

            $this->audit->record('cash_transaction.reversed', 'finance', [
                'actor' => $actor,
                'entity_type' => 'cash_transaction',
                'entity_id' => $transaction->id,
                'before' => $before,
                'after' => $after,
                'reason' => $reason,
            ]);

            return $transaction;
        });
    }

    private function close(User $actor, CashTransaction $transaction, string $reason, string $to, string $action, string $errorMessage): CashTransaction
    {
        return DB::transaction(function () use ($actor, $transaction, $reason, $to, $action, $errorMessage) {
            $transaction = $this->lock($transaction);

            if ($transaction->status !== 'pending') {
                $this->fail($errorMessage);
            }

            $before = $this->snapshot($transaction);

            $transaction->fill([
                'status' => $to,
                'review_note' => $reason,
                'approved_by' => $to === 'rejected' ? $actor->id : $transaction->approved_by,
                'approved_at' => $to === 'rejected' ? now() : $transaction->approved_at,
            ])->save();

            $this->audit->record($action, 'finance', [
                'actor' => $actor,
                'entity_type' => 'cash_transaction',
                'entity_id' => $transaction->id,
                'before' => $before,
                'after' => $this->snapshot($transaction->refresh()),
                'reason' => $reason,
            ]);

            return $transaction;
        });
    }

    private function lock(CashTransaction $transaction): CashTransaction
    {
        return CashTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function snapshot(CashTransaction $transaction): array
    {
        return array_filter([
            'transaction_code' => $transaction->transaction_code,
            'cash_account_id' => (int) $transaction->cash_account_id,
            'category_id' => (int) $transaction->category_id,
            'direction' => $transaction->direction,
            'amount' => (string) $transaction->amount,
            'status' => $transaction->status,
            'source_type' => $transaction->source_type,
            'source_id' => $transaction->source_id,
        ], fn ($v) => $v !== null);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['transaction' => [$message]]);
    }

    private function tell(?int $userId, User $actor, CashTransaction $t, string $title, ?string $body = null, string $priority = 'info'): void
    {
        if (! $userId || (int) $userId === (int) $actor->id) {
            return;
        }

        $this->notifier->toUsers(User::whereKey($userId)->get(), 'finance', $title, [
            'body' => $body, 'priority' => $priority, 'url' => route('finance.transactions.index', [], false),
            'source_type' => 'cash_transaction', 'source_id' => $t->id,
        ]);
    }
}
