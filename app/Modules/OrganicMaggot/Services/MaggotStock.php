<?php

namespace App\Modules\OrganicMaggot\Services;

use App\Models\User;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotBatchMovement;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu menulis ke buku pergerakan stok fisik maggot (Spesifikasi 4.4, 6.2).
 * Batch dikunci saat menulis; stok per (batch, produk) tidak pernah negatif.
 * Dipakai oleh panen sekarang, dan nanti oleh penebusan, penjualan, pakan lele, dan susut.
 */
class MaggotStock
{
    public function move(
        MaggotBatch $batch,
        MaggotProduct $product,
        string $movementType,
        string $direction,
        string|float $quantity,
        ?User $actor,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $reason = null,
        ?string $counterparty = null,
    ): MaggotBatchMovement {
        $milli = $this->toMilli($quantity);

        if ($milli <= 0) {
            throw ValidationException::withMessages(['stock' => [__('Jumlah stok harus lebih dari nol.')]]);
        }

        return DB::transaction(function () use ($batch, $product, $movementType, $direction, $milli, $actor, $referenceType, $referenceId, $reason, $counterparty) {
            MaggotBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            $last = MaggotBatchMovement::where('batch_id', $batch->id)
                ->where('product_id', $product->id)
                ->orderByDesc('id')
                ->first();

            $balance = $last ? $this->toMilli($last->balance_after) : 0;
            $new = $direction === 'in' ? $balance + $milli : $balance - $milli;

            if ($new < 0) {
                throw ValidationException::withMessages(['stock' => [__('Stok maggot tidak mencukupi.')]]);
            }

            return MaggotBatchMovement::create([
                'batch_id' => $batch->id,
                'product_id' => $product->id,
                'movement_type' => $movementType,
                'direction' => $direction,
                'quantity' => $this->fromMilli($milli),
                'balance_after' => $this->fromMilli($new),
                'unit' => $product->unit,
                'counterparty' => $counterparty,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'reason' => $reason,
                'actor_id' => $actor?->id,
                'occurred_at' => now(),
            ]);
        });
    }

    /** Stok saat ini untuk satu pasangan batch dan produk (string "0.000"). */
    public function balance(MaggotBatch|int $batch, MaggotProduct|int $product): string
    {
        $last = MaggotBatchMovement::where('batch_id', $batch instanceof MaggotBatch ? $batch->id : $batch)
            ->where('product_id', $product instanceof MaggotProduct ? $product->id : $product)
            ->orderByDesc('id')
            ->first();

        return $last ? (string) $last->balance_after : '0.000';
    }

    /**
     * Stok terkini setiap pasangan batch-produk yang pernah bergerak.
     *
     * @return Collection<int, MaggotBatchMovement> pergerakan terakhir per pasangan (balance_after = stok)
     */
    public function currentStock(?MaggotBatch $batch = null): Collection
    {
        $latestIds = MaggotBatchMovement::query()
            ->when($batch, fn ($query) => $query->where('batch_id', $batch->id))
            ->selectRaw('MAX(id) as id')
            ->groupBy('batch_id', 'product_id')
            ->pluck('id');

        return MaggotBatchMovement::with(['batch.location', 'product'])
            ->whereIn('id', $latestIds)
            ->get();
    }

    public function toMilli(string|float $value): int
    {
        return (int) round(((float) $value) * 1000);
    }

    public function fromMilli(int $milli): string
    {
        return number_format($milli / 1000, 3, '.', '');
    }
}
