<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\InventoryStock;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu mengubah stok persediaan umum. Baris stok dikunci (urut lokasi) saat menulis,
 * stok tidak pernah negatif, pergerakan hanya-tambah, koreksi lewat reversal beralasan.
 * Hitungan memakai seperseribu satuan (bilangan bulat) agar tidak ada selisih pecahan.
 */
class StockLedger
{
    /** Jenis → [butuh lokasi asal, butuh lokasi tujuan, alasan wajib]. */
    private const RULES = [
        'in' => [false, true, false],
        'out' => [true, false, false],
        'transfer' => [true, true, false],
        'damaged' => [true, false, true],
        'lost' => [true, false, true],
        'adjust_in' => [false, true, true],
        'adjust_out' => [true, false, true],
    ];

    public function __construct(private CodeSequence $codes, private AuditLogger $audit)
    {
    }

    /**
     * @param  array{item_id: int, type: string, quantity: string|float, source_location_id?: ?int, destination_location_id?: ?int, reason?: ?string, idempotency_key?: ?string, reference_type?: ?string, reference_id?: ?int}  $data
     */
    public function move(User $actor, array $data): InventoryMovement
    {
        $type = (string) ($data['type'] ?? '');

        if (! isset(self::RULES[$type])) {
            $this->fail(__('Jenis pergerakan tidak dikenal.'));
        }

        [$needSource, $needDestination, $needReason] = self::RULES[$type];
        $source = $needSource ? (int) ($data['source_location_id'] ?? 0) : null;
        $destination = $needDestination ? (int) ($data['destination_location_id'] ?? 0) : null;
        $reason = isset($data['reason']) ? trim((string) $data['reason']) : null;
        $reason = $reason === '' ? null : $reason;

        if ($needSource && ! $source) {
            $this->fail(__('Pilih lokasi asal.'));
        }

        if ($needDestination && ! $destination) {
            $this->fail(__('Pilih lokasi tujuan.'));
        }

        if ($source && $destination && $source === $destination) {
            $this->fail(__('Lokasi asal dan tujuan harus berbeda.'));
        }

        if ($needReason && $reason === null) {
            $this->fail(__('Alasan wajib diisi.'));
        }

        $milli = $this->toMilli($data['quantity'] ?? 0);

        if ($milli <= 0) {
            $this->fail(__('Jumlah harus lebih dari nol.'));
        }

        $key = $data['idempotency_key'] ?? null;

        if ($key && ($existing = InventoryMovement::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        return DB::transaction(function () use ($actor, $data, $type, $source, $destination, $reason, $milli, $key) {
            $item = InventoryItem::whereKey((int) $data['item_id'])->lockForUpdate()->first();

            if (! $item || ! $item->is_active) {
                $this->fail(__('Barang tidak ditemukan atau tidak aktif.'));
            }

            $locations = StockLocation::whereIn('id', array_filter([$source, $destination]))->get();

            if ($locations->count() !== count(array_unique(array_filter([$source, $destination]))) || $locations->contains(fn ($l) => ! $l->is_active)) {
                $this->fail(__('Lokasi tidak ditemukan atau tidak aktif.'));
            }

            return $this->apply($actor, $item, $type, $milli, $source, $destination, $reason, $key, $data['reference_type'] ?? null, $data['reference_id'] ?? null, null);
        });
    }

    /** Koreksi satu pergerakan dengan pergerakan kebalikannya (alasan wajib). Pergerakan dari dokumen lain hanya boleh di-reversal oleh dokumen sumbernya ($allowReferenced). */
    public function reverse(User $actor, InventoryMovement $movement, string $reason, bool $allowReferenced = false): InventoryMovement
    {
        $reason = trim($reason);

        if ($reason === '') {
            $this->fail(__('Alasan wajib diisi.'));
        }

        return DB::transaction(function () use ($actor, $movement, $reason, $allowReferenced) {
            $original = InventoryMovement::whereKey($movement->id)->lockForUpdate()->firstOrFail();

            if ($original->movement_type === 'reversal') {
                $this->fail(__('Reversal tidak dapat di-reversal lagi.'));
            }

            if (InventoryMovement::where('reversal_of', $original->id)->exists()) {
                $this->fail(__('Pergerakan ini sudah di-reversal.'));
            }

            if ($original->reference_type !== null && ! $allowReferenced) {
                $this->fail(__('Pergerakan dari dokumen lain dibatalkan lewat dokumen sumbernya.'));
            }

            $item = InventoryItem::whereKey($original->item_id)->lockForUpdate()->firstOrFail();

            // Kebalikan: lokasi asal dan tujuan bertukar.
            return $this->apply(
                $actor, $item, 'reversal', $this->toMilli($original->quantity),
                $original->destination_location_id, $original->source_location_id,
                $reason, null, null, null, $original->id,
            );
        });
    }

    /** Stok saat ini per lokasi untuk satu barang. @return Collection<int, InventoryStock> */
    public function stocksFor(int $itemId): Collection
    {
        return InventoryStock::with('location')->where('item_id', $itemId)->orderBy('location_id')->get();
    }

    private function apply(User $actor, InventoryItem $item, string $type, int $milli, ?int $source, ?int $destination, ?string $reason, ?string $key, ?string $refType, ?int $refId, ?int $reversalOf): InventoryMovement
    {
        $ids = array_values(array_unique(array_filter([$source, $destination])));
        sort($ids);

        foreach ($ids as $id) {
            DB::table('inventory_stocks')->insertOrIgnore([
                'item_id' => $item->id, 'location_id' => $id, 'quantity' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Kunci baris stok urut lokasi supaya tidak saling menunggu (deadlock).
        $rows = InventoryStock::where('item_id', $item->id)->whereIn('location_id', $ids)->orderBy('location_id')->lockForUpdate()->get()->keyBy('location_id');

        if ($key && ($existing = InventoryMovement::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        $sourceAfter = null;
        $destinationAfter = null;

        if ($source) {
            $have = $this->toMilli($rows[$source]->quantity);

            if ($have < $milli) {
                $this->fail(__('Stok tidak mencukupi. Stok di lokasi asal :have :unit.', ['have' => $this->fmt($have), 'unit' => $item->unit]));
            }

            $sourceAfter = $have - $milli;
            $rows[$source]->update(['quantity' => $this->fromMilli($sourceAfter)]);
        }

        if ($destination) {
            $destinationAfter = $this->toMilli($rows[$destination]->quantity) + $milli;
            $rows[$destination]->update(['quantity' => $this->fromMilli($destinationAfter)]);
        }

        $movement = InventoryMovement::create([
            'movement_code' => $this->codes->next('MVT', 6),
            'item_id' => $item->id,
            'movement_type' => $type,
            'quantity' => $this->fromMilli($milli),
            'source_location_id' => $source,
            'destination_location_id' => $destination,
            'source_after' => $sourceAfter === null ? null : $this->fromMilli($sourceAfter),
            'destination_after' => $destinationAfter === null ? null : $this->fromMilli($destinationAfter),
            'reason' => $reason,
            'reference_type' => $refType,
            'reference_id' => $refId,
            'reversal_of' => $reversalOf,
            'idempotency_key' => $key,
            'actor_id' => $actor->id,
            'occurred_at' => now(),
        ]);

        $this->audit->record($type === 'reversal' ? 'inventory.movement.reversed' : 'inventory.movement.recorded', 'inventory', [
            'actor' => $actor,
            'entity_type' => 'inventory_movement',
            'entity_id' => $movement->id,
            'reason' => $reason,
            'after' => [
                'movement_code' => $movement->movement_code,
                'item_code' => $item->item_code,
                'type' => $type,
                'quantity' => $this->fromMilli($milli),
                'source_location_id' => $source,
                'destination_location_id' => $destination,
                'reversal_of' => $reversalOf,
            ],
        ]);

        return $movement;
    }

    public function toMilli(string|float|int|null $value): int
    {
        return (int) round(((float) $value) * 1000);
    }

    public function fromMilli(int $milli): string
    {
        return number_format($milli / 1000, 3, '.', '');
    }

    public function fmt(int $milli): string
    {
        return rtrim(rtrim(number_format($milli / 1000, 3, ',', '.'), '0'), ',');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['stock' => [$message]]);
    }
}
