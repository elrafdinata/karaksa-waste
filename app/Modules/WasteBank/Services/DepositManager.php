<?php

namespace App\Modules\WasteBank\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\WasteBank\Models\BankDeposit;
use App\Modules\WasteSorting\Models\WasteIntake;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Setoran Bank Sampah (Spesifikasi 4.3, 5.5, 6.2).
 * - Dibuat otomatis saat intake dikonfirmasi (hanya sumber nasabah, item bertujuan bank_sampah).
 * - Saldo bertambah hanya saat setoran diverifikasi.
 */
class DepositManager
{
    public function __construct(
        private CodeSequence $codes,
        private BankLedger $ledger,
        private AuditLogger $audit,
        private WithdrawalManager $withdrawals,
    ) {
    }

    /**
     * Dipanggil di dalam transaksi konfirmasi intake. Item intake harus sudah dimuat
     * dan nilainya sudah dihitung.
     *
     * @return list<string> kode setoran yang dibuat
     */
    public function createForIntake(User $actor, WasteIntake $intake): array
    {
        if ($intake->source_type !== 'customer' || ! $intake->customer_id) {
            return [];
        }

        $codes = [];

        foreach ($intake->items as $item) {
            if ($item->destination_module !== 'bank_sampah') {
                continue;
            }

            $deposit = BankDeposit::create([
                'deposit_code' => $this->codes->next('DEP', 6),
                'customer_id' => $intake->customer_id,
                'waste_intake_item_id' => $item->id,
                'amount' => $item->calculated_value,
                'status' => 'pending',
            ]);

            $this->audit->record('bank_deposit.created', 'waste_bank', [
                'actor' => $actor,
                'entity_type' => 'bank_deposit',
                'entity_id' => $deposit->id,
                'after' => $this->snapshot($deposit, $intake->intake_code),
            ]);

            $codes[] = $deposit->deposit_code;
        }

        return $codes;
    }

    public function verify(User $actor, BankDeposit $deposit): BankDeposit
    {
        return DB::transaction(function () use ($actor, $deposit) {
            $deposit = BankDeposit::whereKey($deposit->id)->lockForUpdate()->firstOrFail();

            if ($deposit->status !== 'pending') {
                $this->fail('deposit', __('Hanya setoran yang menunggu verifikasi yang dapat diverifikasi.'));
            }

            if ($deposit->amount === null || (float) $deposit->amount <= 0) {
                $this->fail('deposit', __('Tarif belum diatur saat intake dikonfirmasi, jadi setoran ini tidak dapat diverifikasi. Batalkan intake lalu catat ulang setelah tarif diatur.'));
            }

            $customer = Customer::findOrFail($deposit->customer_id);

            if ($customer->status !== 'active') {
                $this->fail('deposit', __('Nasabah nonaktif. Aktifkan kembali sebelum memverifikasi setoran.'));
            }

            $before = $this->snapshot($deposit);

            $entry = $this->ledger->post(
                $customer,
                'credit',
                'in',
                $deposit->amount,
                $actor,
                'bank_deposit',
                $deposit->id,
            );

            $deposit->fill([
                'status' => 'verified',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ])->save();

            $after = $this->snapshot($deposit->refresh());
            $after['balance_after'] = (string) $entry->balance_after;

            $this->audit->record('bank_deposit.verified', 'waste_bank', [
                'actor' => $actor,
                'entity_type' => 'bank_deposit',
                'entity_id' => $deposit->id,
                'before' => $before,
                'after' => $after,
            ]);

            return $deposit;
        });
    }

    /**
     * Reversal setoran yang sudah diverifikasi: saldo dikurangi lewat entri reversal di buku besar
     * (entri kredit asli tidak diubah). Ditolak bila saldo tersedia tidak cukup, misalnya karena
     * sudah ditarik atau tertahan oleh permintaan penarikan yang masih terbuka.
     */
    public function reverse(User $actor, BankDeposit $deposit, string $reason): BankDeposit
    {
        return DB::transaction(function () use ($actor, $deposit, $reason) {
            $deposit = BankDeposit::whereKey($deposit->id)->lockForUpdate()->firstOrFail();

            if ($deposit->status !== 'verified') {
                $this->fail('deposit', __('Hanya setoran yang sudah diverifikasi yang dapat di-reversal.'));
            }

            // Kunci nasabah dulu agar tidak berebut dengan permintaan penarikan.
            $customer = Customer::whereKey($deposit->customer_id)->lockForUpdate()->firstOrFail();

            if ($this->withdrawals->availableCents($customer) < $this->ledger->toCents($deposit->amount)) {
                $this->fail('deposit', __('Saldo tersedia nasabah tidak cukup untuk reversal ini. Saldo mungkin sudah ditarik atau tertahan oleh permintaan penarikan yang masih terbuka. Selesaikan atau batalkan permintaan itu terlebih dahulu.'));
            }

            $before = $this->snapshot($deposit);

            $entry = $this->ledger->post(
                $customer,
                'reversal',
                'out',
                $deposit->amount,
                $actor,
                'bank_deposit',
                $deposit->id,
                $reason,
            );

            $deposit->fill(['status' => 'reversed', 'cancel_reason' => $reason])->save();

            $after = $this->snapshot($deposit->refresh());
            $after['balance_after'] = (string) $entry->balance_after;

            $this->audit->record('bank_deposit.reversed', 'waste_bank', [
                'actor' => $actor,
                'entity_type' => 'bank_deposit',
                'entity_id' => $deposit->id,
                'before' => $before,
                'after' => $after,
                'reason' => $reason,
            ]);

            return $deposit;
        });
    }

    /**
     * Dipanggil di dalam transaksi pembatalan intake.
     * Setoran yang sudah diverifikasi sudah menambah saldo, jadi pembatalan intake ditolak
     * sampai setoran itu di-reversal. Setoran yang masih menunggu ikut dibatalkan.
     */
    public function cancelForIntake(User $actor, WasteIntake $intake, string $reason): void
    {
        $itemIds = $intake->items()->pluck('id');

        $deposits = BankDeposit::whereIn('waste_intake_item_id', $itemIds)->lockForUpdate()->get();

        if ($deposits->contains(fn (BankDeposit $d) => $d->status === 'verified')) {
            $this->fail('intake', __('Intake ini punya setoran yang sudah diverifikasi dan sudah menambah saldo nasabah. Lakukan reversal setoran terlebih dahulu sebelum membatalkan intake.'));
        }

        foreach ($deposits->where('status', 'pending') as $deposit) {
            $before = $this->snapshot($deposit);

            $deposit->fill(['status' => 'cancelled', 'cancel_reason' => $reason])->save();

            $this->audit->record('bank_deposit.cancelled', 'waste_bank', [
                'actor' => $actor,
                'entity_type' => 'bank_deposit',
                'entity_id' => $deposit->id,
                'before' => $before,
                'after' => $this->snapshot($deposit->refresh()),
                'reason' => $reason,
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(BankDeposit $deposit, ?string $intakeCode = null): array
    {
        return array_filter([
            'deposit_code' => $deposit->deposit_code,
            'intake_code' => $intakeCode,
            'customer_id' => (int) $deposit->customer_id,
            'waste_intake_item_id' => (int) $deposit->waste_intake_item_id,
            'amount' => $deposit->amount !== null ? (string) $deposit->amount : null,
            'status' => $deposit->status,
        ], fn ($v) => $v !== null);
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => [$message]]);
    }
}
