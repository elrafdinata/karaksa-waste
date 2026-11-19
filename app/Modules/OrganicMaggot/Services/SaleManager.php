<?php

namespace App\Modules\OrganicMaggot\Services;

use App\Models\User;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use App\Modules\OrganicMaggot\Models\MaggotSale;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penjualan maggot: mengurangi stok batch lewat buku pergerakan stok. Harga dan total disimpan
 * sebagai salinan. Penerimaan kas dicatat lewat tombol "Catat ke kas" di modul Keuangan; penjualan yang sudah dicatat ke kas tidak dapat di-reversal sebelum transaksi kasnya di-reversal.
 */
class SaleManager
{
    public function __construct(
        private CodeSequence $codes,
        private MaggotStock $stock,
        private AuditLogger $audit,
    ) {
    }

    /** @param array{buyer_name: string, quantity: string|float, price_per_unit: string|float, sold_at: string, payment_reference?: ?string, notes?: ?string} $data */
    public function record(User $actor, MaggotBatch $batch, MaggotProduct $product, array $data, string $key): MaggotSale
    {
        if ($existing = MaggotSale::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $batch, $product, $data, $key) {
                $total = number_format(round((float) $data['quantity'] * (float) $data['price_per_unit'], 2), 2, '.', '');

                $sale = MaggotSale::create([
                    'sale_code' => $this->codes->next('SAL', 6),
                    'buyer_name' => $data['buyer_name'],
                    'batch_id' => $batch->id,
                    'product_id' => $product->id,
                    'quantity' => $data['quantity'],
                    'price_per_unit' => $data['price_per_unit'],
                    'total_amount' => $total,
                    'payment_reference' => $data['payment_reference'] ?? null,
                    'sold_at' => $data['sold_at'],
                    'status' => 'recorded',
                    'idempotency_key' => $key,
                    'operator_id' => $actor->id,
                    'notes' => $data['notes'] ?? null,
                ]);

                $movement = $this->stock->move($batch, $product, 'sale', 'out', $data['quantity'], $actor, 'maggot_sale', $sale->id, $sale->sale_code, $data['buyer_name']);

                $this->audit->record('maggot_sale.created', 'maggot', [
                    'actor' => $actor,
                    'entity_type' => 'maggot_sale',
                    'entity_id' => $sale->id,
                    'after' => $this->snapshot($sale->refresh(), $batch) + ['stock_balance_after' => (string) $movement->balance_after],
                ]);

                return $sale;
            });
        } catch (UniqueConstraintViolationException) {
            return MaggotSale::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function reverse(User $actor, MaggotSale $sale, string $reason): MaggotSale
    {
        return DB::transaction(function () use ($actor, $sale, $reason) {
            $sale = MaggotSale::whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($sale->status !== 'recorded') {
                throw ValidationException::withMessages(['sale' => [__('Hanya penjualan yang tercatat yang dapat di-reversal.')]]);
            }

            if ($sale->cash_transaction_id !== null) {
                throw ValidationException::withMessages(['sale' => [__('Penjualan ini sudah dicatat ke kas. Reversal transaksi kasnya dahulu di menu Keuangan.')]]);
            }

            $batch = MaggotBatch::findOrFail($sale->batch_id);
            $product = MaggotProduct::findOrFail($sale->product_id);
            $before = $this->snapshot($sale, $batch);

            $movement = $this->stock->move($batch, $product, 'reversal', 'in', $sale->quantity, $actor, 'maggot_sale', $sale->id, $reason, $sale->buyer_name);

            $sale->fill(['status' => 'reversed', 'reverse_reason' => $reason])->save();

            $this->audit->record('maggot_sale.reversed', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_sale',
                'entity_id' => $sale->id,
                'before' => $before,
                'after' => $this->snapshot($sale->refresh(), $batch) + ['stock_balance_after' => (string) $movement->balance_after],
                'reason' => $reason,
            ]);

            return $sale;
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(MaggotSale $sale, MaggotBatch $batch): array
    {
        return [
            'sale_code' => $sale->sale_code,
            'buyer_name' => $sale->buyer_name,
            'batch_code' => $batch->batch_code,
            'product_id' => (int) $sale->product_id,
            'quantity' => (string) $sale->quantity,
            'price_per_unit' => (string) $sale->price_per_unit,
            'total_amount' => (string) $sale->total_amount,
            'status' => $sale->status,
        ];
    }
}
