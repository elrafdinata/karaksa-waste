<?php

namespace App\Modules\Catfish\Services;

use App\Models\User;
use App\Modules\Catfish\Models\FishHarvest;
use App\Modules\Catfish\Models\FishSale;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penjualan hasil panen lele: berat yang dijual dibatasi sampai sisa berat panen (tidak boleh negatif).
 * Harga dan total disimpan sebagai salinan. Penerimaan kas dicatat lewat tombol "Catat ke kas" di modul Keuangan; penjualan yang sudah dicatat ke kas tidak dapat di-reversal sebelum transaksi kasnya di-reversal.
 */
class FishSaleManager
{
    public function __construct(
        private CodeSequence $codes,
        private AuditLogger $audit,
    ) {
    }

    /** Sisa berat panen yang belum dijual (kg, string "0.000"). */
    public function remaining(FishHarvest $harvest): string
    {
        $sold = FishSale::where('harvest_id', $harvest->id)->where('status', 'recorded')->sum('weight_kg');

        return number_format(($this->milli($harvest->weight_kg) - $this->milli($sold)) / 1000, 3, '.', '');
    }

    /** @param array{buyer_name: string, weight_kg: string|float, price_per_kg: string|float, sold_at: string, payment_reference?: ?string, notes?: ?string} $data */
    public function record(User $actor, FishHarvest $harvest, array $data, string $key): FishSale
    {
        if ($existing = FishSale::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $harvest, $data, $key) {
                $harvest = FishHarvest::whereKey($harvest->id)->lockForUpdate()->firstOrFail();

                if ($harvest->status !== 'recorded') {
                    $this->fail(__('Panen ini sudah di-reversal dan tidak dapat dijual.'));
                }

                if ($harvest->harvested_on->gt($data['sold_at'])) {
                    $this->fail(__('Tanggal penjualan tidak boleh sebelum tanggal panen.'));
                }

                $remaining = $this->remaining($harvest);

                if ($this->milli($data['weight_kg']) > $this->milli($remaining)) {
                    $this->fail(__('Berat melebihi sisa hasil panen (:remaining kg).', ['remaining' => rtrim(rtrim(number_format((float) $remaining, 3, ',', '.'), '0'), ',')]));
                }

                $total = number_format(round((float) $data['weight_kg'] * (float) $data['price_per_kg'], 2), 2, '.', '');

                $sale = FishSale::create([
                    'sale_code' => $this->codes->next('SLF', 6),
                    'harvest_id' => $harvest->id,
                    'buyer_name' => $data['buyer_name'],
                    'weight_kg' => $data['weight_kg'],
                    'price_per_kg' => $data['price_per_kg'],
                    'total_amount' => $total,
                    'payment_reference' => $data['payment_reference'] ?? null,
                    'sold_at' => $data['sold_at'],
                    'status' => 'recorded',
                    'idempotency_key' => $key,
                    'operator_id' => $actor->id,
                    'notes' => $data['notes'] ?? null,
                ]);

                $this->audit->record('catfish_sale.created', 'catfish', [
                    'actor' => $actor,
                    'entity_type' => 'fish_sale',
                    'entity_id' => $sale->id,
                    'after' => $this->snapshot($sale->refresh(), $harvest) + ['remaining_after' => $this->remaining($harvest)],
                ]);

                return $sale;
            });
        } catch (UniqueConstraintViolationException) {
            return FishSale::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function reverse(User $actor, FishSale $sale, string $reason): FishSale
    {
        return DB::transaction(function () use ($actor, $sale, $reason) {
            $harvest = FishHarvest::whereKey($sale->harvest_id)->lockForUpdate()->firstOrFail();
            $sale = FishSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status !== 'recorded') {
                $this->fail(__('Hanya penjualan yang tercatat yang dapat di-reversal.'));
            }

            if ($sale->cash_transaction_id !== null) {
                $this->fail(__('Penjualan ini sudah dicatat ke kas. Reversal transaksi kasnya dahulu di menu Keuangan.'));
            }

            $before = $this->snapshot($sale, $harvest);

            $sale->fill(['status' => 'reversed', 'reverse_reason' => $reason])->save();

            $this->audit->record('catfish_sale.reversed', 'catfish', [
                'actor' => $actor,
                'entity_type' => 'fish_sale',
                'entity_id' => $sale->id,
                'before' => $before,
                'after' => $this->snapshot($sale->refresh(), $harvest) + ['remaining_after' => $this->remaining($harvest)],
                'reason' => $reason,
            ]);

            return $sale;
        });
    }

    private function milli(string|float $value): int
    {
        return (int) round(((float) $value) * 1000);
    }

    /** @return array<string, mixed> */
    private function snapshot(FishSale $sale, FishHarvest $harvest): array
    {
        return [
            'sale_code' => $sale->sale_code,
            'harvest_code' => $harvest->harvest_code,
            'buyer_name' => $sale->buyer_name,
            'weight_kg' => (string) $sale->weight_kg,
            'price_per_kg' => (string) $sale->price_per_kg,
            'total_amount' => (string) $sale->total_amount,
            'status' => $sale->status,
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['sale' => [$message]]);
    }
}
