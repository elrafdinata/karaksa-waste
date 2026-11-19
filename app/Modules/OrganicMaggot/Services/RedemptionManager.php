<?php

namespace App\Modules\OrganicMaggot\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use App\Modules\OrganicMaggot\Models\MaggotRedemption;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penebusan maggot (Spesifikasi 4.4, 5.2, 6.2):
 * mengurangi kredit nasabah dan stok batch dalam SATU transaksi; bila salah satu gagal, keduanya batal.
 * Rasio tetap 1 kredit = 1 gram; minimum 50 gram; saldo dan stok tidak boleh negatif.
 */
class RedemptionManager
{
    public const MINIMUM_GRAMS = 50;

    public function __construct(
        private CodeSequence $codes,
        private MaggotLedger $credits,
        private MaggotStock $stock,
        private AuditLogger $audit,
    ) {
    }

    public function redeem(User $actor, Customer $customer, MaggotBatch $batch, MaggotProduct $product, int $grams, string $key): MaggotRedemption
    {
        if ($existing = MaggotRedemption::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $customer, $batch, $product, $grams, $key) {
                $customer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();

                if ($customer->status !== 'active') {
                    $this->fail(__('Nasabah nonaktif tidak dapat menebus maggot.'));
                }

                if ($grams < self::MINIMUM_GRAMS) {
                    $this->fail(__('Penebusan minimum :min gram.', ['min' => self::MINIMUM_GRAMS]));
                }

                $redemption = MaggotRedemption::create([
                    'redemption_code' => $this->codes->next('RDM', 6),
                    'customer_id' => $customer->id,
                    'batch_id' => $batch->id,
                    'product_id' => $product->id,
                    'grams' => $grams,
                    'credit_used' => number_format($grams, 3, '.', ''),
                    'status' => 'recorded',
                    'idempotency_key' => $key,
                    'operator_id' => $actor->id,
                    'redeemed_at' => now(),
                ]);

                // Keduanya melempar ValidationException (rollback) bila saldo atau stok tidak cukup.
                $credit = $this->credits->post($customer, 'debit', 'out', $grams, $actor, 'maggot_redemption', $redemption->id, $redemption->redemption_code);
                $movement = $this->stock->move($batch, $product, 'redemption', 'out', $grams / 1000, $actor, 'maggot_redemption', $redemption->id, $redemption->redemption_code, $customer->name);

                $this->audit->record('maggot_redemption.created', 'maggot', [
                    'actor' => $actor,
                    'entity_type' => 'maggot_redemption',
                    'entity_id' => $redemption->id,
                    'after' => $this->snapshot($redemption->refresh(), $batch) + [
                        'credit_balance_after' => (string) $credit->balance_after,
                        'stock_balance_after' => (string) $movement->balance_after,
                    ],
                ]);

                return $redemption;
            });
        } catch (UniqueConstraintViolationException) {
            return MaggotRedemption::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function reverse(User $actor, MaggotRedemption $redemption, string $reason): MaggotRedemption
    {
        return DB::transaction(function () use ($actor, $redemption, $reason) {
            $redemption = MaggotRedemption::whereKey($redemption->id)->lockForUpdate()->firstOrFail();

            if ($redemption->status !== 'recorded') {
                $this->fail(__('Hanya penebusan yang tercatat yang dapat di-reversal.'));
            }

            $customer = Customer::findOrFail($redemption->customer_id);
            $batch = MaggotBatch::findOrFail($redemption->batch_id);
            $product = MaggotProduct::findOrFail($redemption->product_id);
            $before = $this->snapshot($redemption, $batch);

            $credit = $this->credits->post($customer, 'reversal', 'in', $redemption->credit_used, $actor, 'maggot_redemption', $redemption->id, $reason);
            $movement = $this->stock->move($batch, $product, 'reversal', 'in', $redemption->grams / 1000, $actor, 'maggot_redemption', $redemption->id, $reason, $customer->name);

            $redemption->fill(['status' => 'reversed', 'reverse_reason' => $reason])->save();

            $this->audit->record('maggot_redemption.reversed', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_redemption',
                'entity_id' => $redemption->id,
                'before' => $before,
                'after' => $this->snapshot($redemption->refresh(), $batch) + [
                    'credit_balance_after' => (string) $credit->balance_after,
                    'stock_balance_after' => (string) $movement->balance_after,
                ],
                'reason' => $reason,
            ]);

            return $redemption;
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(MaggotRedemption $redemption, MaggotBatch $batch): array
    {
        return [
            'redemption_code' => $redemption->redemption_code,
            'customer_id' => (int) $redemption->customer_id,
            'batch_code' => $batch->batch_code,
            'product_id' => (int) $redemption->product_id,
            'grams' => (int) $redemption->grams,
            'credit_used' => (string) $redemption->credit_used,
            'status' => $redemption->status,
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['redemption' => [$message]]);
    }
}
