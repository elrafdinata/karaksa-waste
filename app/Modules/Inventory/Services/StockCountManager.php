<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryCount;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryStock;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stok opname. Hitung fisik dicatat sebagai dokumen berstatus pending dan TIDAK mengubah stok.
 * Saat disetujui orang lain (bukan pembuat), selisih dicatat sebagai pergerakan koreksi lewat StockLedger.
 * Selisih dihitung terhadap potret stok saat dihitung, sehingga pergerakan yang terjadi sesudahnya tidak tertimpa.
 */
class StockCountManager
{
    public function __construct(
        private StockLedger $ledger,
        private CodeSequence $codes,
        private AuditLogger $audit,
        private \App\Modules\Notifications\Services\Notifier $notifier,
    ) {
    }

    /**
     * @param  array<int, array{counted?: mixed, note?: ?string}>  $lines  kunci = item_id; baris tanpa hasil hitung dilewati
     */
    public function create(User $actor, int $locationId, array $lines, ?string $notes, ?string $key): InventoryCount
    {
        $result = $this->performCreate($actor, $locationId, $lines, $notes, $key);

        if ($result->wasRecentlyCreated) {
            $this->notifier->toPermission('inventory.approve', 'inventory', __('Opname :code menunggu persetujuan', ['code' => $result->count_code]), [
                'url' => route('inventory.counts.show', $result->id, false),
                'exclude' => $actor, 'group_key' => 'count-pending', 'source_type' => 'inventory_count', 'source_id' => $result->id,
            ]);
        }

        return $result;
    }

    private function performCreate(User $actor, int $locationId, array $lines, ?string $notes, ?string $key): InventoryCount
    {
        if ($key && ($existing = InventoryCount::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        $location = StockLocation::find($locationId);

        if (! $location || ! $location->is_active) {
            $this->fail(__('Lokasi tidak ditemukan atau tidak aktif.'));
        }

        $counted = [];

        foreach ($lines as $itemId => $line) {
            $raw = $line['counted'] ?? null;

            if ($raw === null || trim((string) $raw) === '') {
                continue;
            }

            if (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > 99999999) {
                $this->fail(__('Hasil hitung harus berupa angka tidak negatif.'));
            }

            $counted[(int) $itemId] = ['milli' => $this->ledger->toMilli($raw), 'note' => trim((string) ($line['note'] ?? ''))];
        }

        if ($counted === []) {
            $this->fail(__('Isi hasil hitung minimal satu barang.'));
        }

        return DB::transaction(function () use ($actor, $location, $counted, $notes, $key) {
            $items = InventoryItem::whereIn('id', array_keys($counted))->where('is_active', true)->get()->keyBy('id');
            $stocks = InventoryStock::where('location_id', $location->id)->whereIn('item_id', array_keys($counted))->pluck('quantity', 'item_id');

            $rows = [];

            foreach ($counted as $itemId => $c) {
                $item = $items[$itemId] ?? null;

                if (! $item) {
                    $this->fail(__('Barang tidak ditemukan atau tidak aktif.'));
                }

                $system = $this->ledger->toMilli($stocks[$itemId] ?? 0);
                $diff = $c['milli'] - $system;

                if ($diff !== 0 && $c['note'] === '') {
                    $this->fail(__('Selisih pada :item wajib diberi alasan.', ['item' => $item->name]));
                }

                $rows[] = [
                    'item_id' => $itemId,
                    'system_qty' => $this->ledger->fromMilli($system),
                    'counted_qty' => $this->ledger->fromMilli($c['milli']),
                    'difference' => $this->ledger->fromMilli($diff),
                    'note' => $c['note'] === '' ? null : mb_substr($c['note'], 0, 500),
                ];
            }

            $count = InventoryCount::create([
                'count_code' => $this->codes->next('OPN', 6),
                'location_id' => $location->id,
                'status' => 'pending',
                'notes' => $notes ? trim($notes) : null,
                'idempotency_key' => $key,
                'created_by' => $actor->id,
            ]);

            foreach ($rows as $r) {
                $count->lines()->create($r);
            }

            $this->audit->record('inventory.count.created', 'inventory', [
                'actor' => $actor,
                'entity_type' => 'inventory_count',
                'entity_id' => $count->id,
                'after' => ['count_code' => $count->count_code, 'location_id' => $location->id, 'lines' => count($rows)],
            ]);

            return $count;
        });
    }

    public function approve(User $actor, InventoryCount $count): InventoryCount
    {
        $result = $this->performApprove($actor, $count);

        $this->tell($result->created_by, $actor, $result, __('Opname :code disetujui', ['code' => $result->count_code]));

        return $result;
    }

    private function performApprove(User $actor, InventoryCount $count): InventoryCount
    {
        return DB::transaction(function () use ($actor, $count) {
            $count = InventoryCount::whereKey($count->id)->lockForUpdate()->firstOrFail();

            if ($count->status !== 'pending') {
                $this->fail(__('Hanya opname yang menunggu persetujuan yang dapat disetujui.'));
            }

            if ((int) $count->created_by === (int) $actor->id) {
                $this->fail(__('Pembuat opname tidak dapat menyetujui opname sendiri.'));
            }

            $adjusted = 0;

            foreach ($count->lines()->orderBy('id')->get() as $line) {
                $milli = $this->ledger->toMilli($line->difference);

                if ($milli === 0) {
                    continue;
                }

                // Koreksi memakai lokasi opname; alasan diambil dari catatan baris. Gagal bila stok tidak cukup untuk koreksi kurang.
                $this->ledger->move($actor, [
                    'item_id' => $line->item_id,
                    'type' => $milli > 0 ? 'adjust_in' : 'adjust_out',
                    'quantity' => $this->ledger->fromMilli(abs($milli)),
                    'source_location_id' => $milli < 0 ? $count->location_id : null,
                    'destination_location_id' => $milli > 0 ? $count->location_id : null,
                    'reason' => __('Opname :code', ['code' => $count->count_code]).': '.$line->note,
                    'idempotency_key' => 'count-'.$count->id.'-'.$line->id,
                    'reference_type' => 'stock_count',
                    'reference_id' => $count->id,
                ]);

                $adjusted++;
            }

            $count->update(['status' => 'approved', 'reviewed_by' => $actor->id, 'reviewed_at' => now()]);

            $this->audit->record('inventory.count.approved', 'inventory', [
                'actor' => $actor,
                'entity_type' => 'inventory_count',
                'entity_id' => $count->id,
                'after' => ['count_code' => $count->count_code, 'adjusted_lines' => $adjusted],
            ]);

            return $count;
        });
    }

    public function reject(User $actor, InventoryCount $count, string $reason): InventoryCount
    {
        $result = $this->performReject($actor, $count, $reason);

        $this->tell($result->created_by, $actor, $result, __('Opname :code ditolak', ['code' => $result->count_code]), $reason, 'warning');

        return $result;
    }

    private function performReject(User $actor, InventoryCount $count, string $reason): InventoryCount
    {
        return $this->close($actor, $count, $reason, 'rejected', true);
    }

    public function cancel(User $actor, InventoryCount $count, string $reason): InventoryCount
    {
        return $this->close($actor, $count, $reason, 'cancelled', false);
    }

    private function close(User $actor, InventoryCount $count, string $reason, string $status, bool $otherThanCreator): InventoryCount
    {
        $reason = trim($reason);

        if ($reason === '') {
            $this->fail(__('Alasan wajib diisi.'));
        }

        return DB::transaction(function () use ($actor, $count, $reason, $status, $otherThanCreator) {
            $count = InventoryCount::whereKey($count->id)->lockForUpdate()->firstOrFail();

            if ($count->status !== 'pending') {
                $this->fail(__('Hanya opname yang menunggu persetujuan yang dapat ditolak atau dibatalkan.'));
            }

            if ($otherThanCreator && (int) $count->created_by === (int) $actor->id) {
                $this->fail(__('Pembuat opname tidak dapat menolak opname sendiri. Gunakan Batalkan.'));
            }

            $count->update(['status' => $status, 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $reason]);

            $this->audit->record('inventory.count.'.$status, 'inventory', [
                'actor' => $actor,
                'entity_type' => 'inventory_count',
                'entity_id' => $count->id,
                'reason' => $reason,
                'after' => ['count_code' => $count->count_code],
            ]);

            return $count;
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['count' => [$message]]);
    }

    private function tell(?int $userId, User $actor, InventoryCount $c, string $title, ?string $body = null, string $priority = 'info'): void
    {
        if (! $userId || (int) $userId === (int) $actor->id) {
            return;
        }

        $this->notifier->toUsers(User::whereKey($userId)->get(), 'inventory', $title, [
            'body' => $body, 'priority' => $priority, 'url' => route('inventory.counts.show', $c->id, false),
            'source_type' => 'inventory_count', 'source_id' => $c->id,
        ]);
    }
}
