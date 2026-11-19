<?php

namespace App\Modules\OrganicMaggot\Services;

use App\Models\User;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotHarvest;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Batch budidaya maggot dan panen (Spesifikasi 4.4).
 * Panen menambah stok lewat buku pergerakan stok; reversal panen ditolak bila stoknya sudah terpakai.
 */
class BatchManager
{
    public function __construct(
        private CodeSequence $codes,
        private MaggotStock $stock,
        private AuditLogger $audit,
    ) {
    }

    /** @param array{source?: ?string, started_at: string, location_id: int|string, notes?: ?string} $data */
    public function createBatch(User $actor, array $data): MaggotBatch
    {
        return DB::transaction(function () use ($actor, $data) {
            $batch = MaggotBatch::create([
                'batch_code' => $this->codes->next('MGB', 4),
                'source' => $data['source'] ?? null,
                'started_at' => $data['started_at'],
                'location_id' => $data['location_id'],
                'current_status' => 'active',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->audit->record('maggot_batch.created', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_batch',
                'entity_id' => $batch->id,
                'after' => $this->batchSnapshot($batch->refresh()),
            ]);

            return $batch;
        });
    }

    /** Batch ditutup tidak menerima panen baru; stok yang ada tetap bisa dipakai. */
    public function closeBatch(User $actor, MaggotBatch $batch): MaggotBatch
    {
        return DB::transaction(function () use ($actor, $batch) {
            $batch = MaggotBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            if (! $batch->isActive()) {
                $this->fail(__('Batch ini sudah ditutup.'));
            }

            $before = $this->batchSnapshot($batch);

            $batch->fill([
                'current_status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ])->save();

            $this->audit->record('maggot_batch.closed', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_batch',
                'entity_id' => $batch->id,
                'before' => $before,
                'after' => $this->batchSnapshot($batch->refresh()),
            ]);

            return $batch;
        });
    }

    public function recordHarvest(User $actor, MaggotBatch $batch, MaggotProduct $product, string|float $quantity, string $harvestedAt): MaggotHarvest
    {
        return DB::transaction(function () use ($actor, $batch, $product, $quantity, $harvestedAt) {
            $batch = MaggotBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

            if (! $batch->isActive()) {
                $this->fail(__('Batch sudah ditutup dan tidak menerima panen baru.'));
            }

            if (! $product->is_active) {
                $this->fail(__('Produk maggot nonaktif.'));
            }

            if ($batch->started_at->gt($harvestedAt)) {
                $this->fail(__('Tanggal panen tidak boleh sebelum tanggal mulai batch.'));
            }

            $harvest = MaggotHarvest::create([
                'batch_id' => $batch->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'harvested_at' => $harvestedAt,
                'operator_id' => $actor->id,
                'status' => 'recorded',
            ]);

            $movement = $this->stock->move(
                $batch,
                $product,
                'harvest',
                'in',
                $quantity,
                $actor,
                'maggot_harvest',
                $harvest->id,
            );

            $this->audit->record('maggot_harvest.recorded', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_harvest',
                'entity_id' => $harvest->id,
                'after' => $this->harvestSnapshot($batch, $harvest->refresh()) + ['balance_after' => (string) $movement->balance_after],
            ]);

            return $harvest;
        });
    }

    public function reverseHarvest(User $actor, MaggotHarvest $harvest, string $reason): MaggotHarvest
    {
        return DB::transaction(function () use ($actor, $harvest, $reason) {
            $batch = MaggotBatch::whereKey($harvest->batch_id)->lockForUpdate()->firstOrFail();
            $harvest = MaggotHarvest::whereKey($harvest->id)->lockForUpdate()->firstOrFail();

            if ($harvest->status !== 'recorded') {
                $this->fail(__('Hanya panen yang tercatat yang dapat di-reversal.'));
            }

            $product = MaggotProduct::findOrFail($harvest->product_id);

            if ($this->stock->toMilli($this->stock->balance($batch, $product)) < $this->stock->toMilli($harvest->quantity)) {
                $this->fail(__('Stok batch tidak cukup untuk reversal ini. Hasil panennya mungkin sudah terpakai.'));
            }

            $before = $this->harvestSnapshot($batch, $harvest);

            $movement = $this->stock->move(
                $batch,
                $product,
                'reversal',
                'out',
                $harvest->quantity,
                $actor,
                'maggot_harvest',
                $harvest->id,
                $reason,
            );

            $harvest->fill(['status' => 'reversed', 'reverse_reason' => $reason])->save();

            $this->audit->record('maggot_harvest.reversed', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_harvest',
                'entity_id' => $harvest->id,
                'before' => $before,
                'after' => $this->harvestSnapshot($batch, $harvest->refresh()) + ['balance_after' => (string) $movement->balance_after],
                'reason' => $reason,
            ]);

            return $harvest;
        });
    }

    /** @return array<string, mixed> */
    private function batchSnapshot(MaggotBatch $batch): array
    {
        return [
            'batch_code' => $batch->batch_code,
            'source' => $batch->source,
            'started_at' => $batch->started_at?->toDateString(),
            'location_id' => (int) $batch->location_id,
            'status' => $batch->current_status,
        ];
    }

    /** @return array<string, mixed> */
    private function harvestSnapshot(MaggotBatch $batch, MaggotHarvest $harvest): array
    {
        return [
            'batch_code' => $batch->batch_code,
            'product_id' => (int) $harvest->product_id,
            'quantity' => (string) $harvest->quantity,
            'harvested_at' => $harvest->harvested_at?->toDateString(),
            'status' => $harvest->status,
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['batch' => [$message]]);
    }
}
