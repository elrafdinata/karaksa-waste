<?php

namespace App\Modules\WasteBank\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\WasteBank\Models\BankPayout;
use App\Modules\WasteBank\Models\BankWithdrawal;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penarikan saldo (Spesifikasi 4.3, 6.2, 6.3):
 * - minimum Rp 5.000 (keputusan tetap);
 * - permintaan pending/approved tidak mengurangi saldo; saldo berkurang hanya saat dibayar;
 * - pembuat permintaan tidak boleh menyetujui atau membayar permintaannya sendiri (maker-checker);
 * - jumlah dibatasi sampai saldo tersedia (saldo dikurangi permintaan lain yang masih terbuka).
 */
class WithdrawalManager
{
    public const MINIMUM = 5000;

    public function __construct(
        private CodeSequence $codes,
        private BankLedger $ledger,
        private AuditLogger $audit,
        private \App\Modules\Notifications\Services\Notifier $notifier,
    ) {
    }

    /** Saldo tersedia untuk permintaan baru, dalam sen. */
    public function availableCents(Customer $customer): int
    {
        $balance = $this->ledger->toCents($this->ledger->balance($customer));

        $open = BankWithdrawal::where('customer_id', $customer->id)
            ->whereIn('status', ['pending', 'approved'])
            ->sum('amount');

        return $balance - $this->ledger->toCents($open);
    }

    public function available(Customer $customer): string
    {
        return $this->ledger->fromCents($this->availableCents($customer));
    }

    public function request(User $actor, Customer $customer, string|float $amount, string $key, ?string $note): BankWithdrawal
    {
        $result = $this->performRequest($actor, $customer, $amount, $key, $note);

        if ($result->wasRecentlyCreated) {
            $this->notifier->toPermission('waste_bank.approve', 'waste_bank', __('Permintaan penarikan :code', ['code' => $result->request_code]), [
                'body' => 'Rp '.number_format((float) $result->amount, 0, ',', '.'), 'url' => route('bank.withdrawals.show', $result->id, false),
                'exclude' => $actor, 'group_key' => 'withdrawal-new', 'source_type' => 'bank_withdrawal', 'source_id' => $result->id,
            ]);
        }

        return $result;
    }

    private function performRequest(User $actor, Customer $customer, string|float $amount, string $key, ?string $note): BankWithdrawal
    {
        if ($existing = BankWithdrawal::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $customer, $amount, $key, $note) {
                $customer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();

                if ($customer->status !== 'active') {
                    $this->fail(__('Nasabah nonaktif tidak dapat membuat permintaan penarikan.'));
                }

                $cents = $this->ledger->toCents($amount);

                if ($cents < self::MINIMUM * 100) {
                    $this->fail(__('Penarikan minimum Rp :min.', ['min' => number_format(self::MINIMUM, 0, ',', '.')]));
                }

                $available = $this->availableCents($customer);

                if ($cents > $available) {
                    $this->fail(__('Jumlah melebihi saldo tersedia (Rp :available).', [
                        'available' => number_format(max($available, 0) / 100, 0, ',', '.'),
                    ]));
                }

                $withdrawal = BankWithdrawal::create([
                    'request_code' => $this->codes->next('WDR', 6),
                    'customer_id' => $customer->id,
                    'amount' => $this->ledger->fromCents($cents),
                    'status' => 'pending',
                    'idempotency_key' => $key,
                    'requested_by' => $actor->id,
                    'requested_at' => now(),
                    'review_note' => $note,
                ]);

                $this->audit->record('bank_withdrawal.requested', 'waste_bank', [
                    'actor' => $actor,
                    'entity_type' => 'bank_withdrawal',
                    'entity_id' => $withdrawal->id,
                    'after' => $this->snapshot($withdrawal),
                ]);

                return $withdrawal;
            });
        } catch (UniqueConstraintViolationException) {
            // Permintaan ganda dengan kunci yang sama: kembalikan yang sudah terbentuk.
            return BankWithdrawal::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function approve(User $actor, BankWithdrawal $withdrawal): BankWithdrawal
    {
        $result = $this->performApprove($actor, $withdrawal);

        $this->tell($result->requested_by, $actor, $result, __('Penarikan :code disetujui', ['code' => $result->request_code]), __('Menunggu pembayaran.'));

        return $result;
    }

    private function performApprove(User $actor, BankWithdrawal $withdrawal): BankWithdrawal
    {
        return DB::transaction(function () use ($actor, $withdrawal) {
            $withdrawal = $this->lock($withdrawal);

            if ($withdrawal->status !== 'pending') {
                $this->fail(__('Hanya permintaan yang menunggu persetujuan yang dapat disetujui.'));
            }

            $this->assertNotRequester($actor, $withdrawal);

            $balance = $this->ledger->toCents($this->ledger->balance($withdrawal->customer_id));

            if ($balance < $this->ledger->toCents($withdrawal->amount)) {
                $this->fail(__('Saldo nasabah tidak mencukupi untuk permintaan ini.'));
            }

            $before = $this->snapshot($withdrawal);

            $withdrawal->fill([
                'status' => 'approved',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            $this->audit->record('bank_withdrawal.approved', 'waste_bank', [
                'actor' => $actor,
                'entity_type' => 'bank_withdrawal',
                'entity_id' => $withdrawal->id,
                'before' => $before,
                'after' => $this->snapshot($withdrawal->refresh()),
            ]);

            return $withdrawal;
        });
    }

    public function reject(User $actor, BankWithdrawal $withdrawal, string $reason): BankWithdrawal
    {
        $result = $this->performReject($actor, $withdrawal, $reason);

        $this->tell($result->requested_by, $actor, $result, __('Penarikan :code ditolak', ['code' => $result->request_code]), $reason, 'warning');

        return $result;
    }

    private function performReject(User $actor, BankWithdrawal $withdrawal, string $reason): BankWithdrawal
    {
        return $this->close($actor, $withdrawal, $reason, ['pending'], 'rejected', 'bank_withdrawal.rejected',
            __('Hanya permintaan yang menunggu persetujuan yang dapat ditolak.'));
    }

    public function cancel(User $actor, BankWithdrawal $withdrawal, string $reason): BankWithdrawal
    {
        return $this->close($actor, $withdrawal, $reason, ['pending', 'approved'], 'cancelled', 'bank_withdrawal.cancelled',
            __('Hanya permintaan yang belum dibayar yang dapat dibatalkan.'));
    }

    /** Pembayaran: satu-satunya langkah yang mengurangi saldo (debit buku besar). */
    public function pay(User $actor, BankWithdrawal $withdrawal, string $reference): BankWithdrawal
    {
        $result = $this->performPay($actor, $withdrawal, $reference);

        $this->tell($result->requested_by, $actor, $result, __('Penarikan :code sudah dibayar', ['code' => $result->request_code]));

        return $result;
    }

    private function performPay(User $actor, BankWithdrawal $withdrawal, string $reference): BankWithdrawal
    {
        return DB::transaction(function () use ($actor, $withdrawal, $reference) {
            $withdrawal = $this->lock($withdrawal);

            if ($withdrawal->status !== 'approved') {
                $this->fail(__('Hanya permintaan yang sudah disetujui yang dapat dibayar.'));
            }

            $this->assertNotRequester($actor, $withdrawal);

            $customer = Customer::findOrFail($withdrawal->customer_id);
            $before = $this->snapshot($withdrawal);

            $payout = BankPayout::create([
                'withdrawal_request_id' => $withdrawal->id,
                'customer_id' => $customer->id,
                'amount' => $withdrawal->amount,
                'paid_by' => $actor->id,
                'paid_at' => now(),
                'payment_reference' => $reference,
            ]);

            // Melempar ValidationException (rollback) bila saldo tidak cukup.
            $entry = $this->ledger->post(
                $customer,
                'debit',
                'out',
                $withdrawal->amount,
                $actor,
                'bank_payout',
                $payout->id,
                $withdrawal->request_code,
            );

            $payout->update(['customer_bank_ledger_id' => $entry->id]);

            $withdrawal->fill([
                'status' => 'paid',
                'paid_at' => $payout->paid_at,
                'payment_reference' => $reference,
            ])->save();

            $after = $this->snapshot($withdrawal->refresh());
            $after['balance_after'] = (string) $entry->balance_after;

            $this->audit->record('bank_withdrawal.paid', 'waste_bank', [
                'actor' => $actor,
                'entity_type' => 'bank_withdrawal',
                'entity_id' => $withdrawal->id,
                'before' => $before,
                'after' => $after,
            ]);

            return $withdrawal;
        });
    }

    /**
     * @param  list<string>  $allowedFrom
     */
    private function close(User $actor, BankWithdrawal $withdrawal, string $reason, array $allowedFrom, string $to, string $action, string $errorMessage): BankWithdrawal
    {
        return DB::transaction(function () use ($actor, $withdrawal, $reason, $allowedFrom, $to, $action, $errorMessage) {
            $withdrawal = $this->lock($withdrawal);

            if (! in_array($withdrawal->status, $allowedFrom, true)) {
                $this->fail($errorMessage);
            }

            $before = $this->snapshot($withdrawal);

            $withdrawal->fill([
                'status' => $to,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_note' => $reason,
            ])->save();

            $this->audit->record($action, 'waste_bank', [
                'actor' => $actor,
                'entity_type' => 'bank_withdrawal',
                'entity_id' => $withdrawal->id,
                'before' => $before,
                'after' => $this->snapshot($withdrawal->refresh()),
                'reason' => $reason,
            ]);

            return $withdrawal;
        });
    }

    private function lock(BankWithdrawal $withdrawal): BankWithdrawal
    {
        return BankWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
    }

    private function assertNotRequester(User $actor, BankWithdrawal $withdrawal): void
    {
        if ($withdrawal->requested_by !== null && (int) $withdrawal->requested_by === (int) $actor->id) {
            $this->fail(__('Pembuat permintaan tidak dapat menyetujui atau membayar permintaannya sendiri.'));
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(BankWithdrawal $withdrawal): array
    {
        return array_filter([
            'request_code' => $withdrawal->request_code,
            'customer_id' => (int) $withdrawal->customer_id,
            'amount' => (string) $withdrawal->amount,
            'status' => $withdrawal->status,
            'payment_reference' => $withdrawal->payment_reference,
        ], fn ($v) => $v !== null);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['withdrawal' => [$message]]);
    }

    private function tell(?int $userId, User $actor, BankWithdrawal $w, string $title, ?string $body = null, string $priority = 'info'): void
    {
        if (! $userId || (int) $userId === (int) $actor->id) {
            return;
        }

        $this->notifier->toUsers(User::whereKey($userId)->get(), 'waste_bank', $title, [
            'body' => $body, 'priority' => $priority, 'url' => route('bank.withdrawals.show', $w->id, false),
            'source_type' => 'bank_withdrawal', 'source_id' => $w->id,
        ]);
    }
}
