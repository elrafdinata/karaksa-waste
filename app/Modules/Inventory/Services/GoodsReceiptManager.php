<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\PartnerGoodsReceipt;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Partnership\Models\PartnerSupport;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penerimaan barang dukungan mitra ke stok lewat tombol eksplisit. Tidak menyentuh kas dan bukan pendapatan.
 * Stok bertambah lewat StockLedger (jenis Masuk, tertaut ke penerimaan). Urutan kunci: dukungan → (barang → stok).
 */
class GoodsReceiptManager
{
    public function __construct(
        private StockLedger $ledger,
        private CodeSequence $codes,
        private AuditLogger $audit,
    ) {
    }

    /** Jumlah dukungan yang sudah diterima ke stok (aktif), seperseribu satuan. */
    public function receivedMilli(int $supportId): int
    {
        return $this->ledger->toMilli(
            DB::table('partner_goods_receipts')->where('support_id', $supportId)->where('status', 'recorded')->sum('quantity')
        );
    }

    public function remainingMilli(PartnerSupport $support): int
    {
        return $this->ledger->toMilli($support->quantity) - $this->receivedMilli($support->id);
    }

    public function receive(User $actor, PartnerSupport $support, int $itemId, int $locationId, string|float $quantity, string $receivedOn, ?string $conditionNote, ?string $notes, ?string $key): PartnerGoodsReceipt
    {
        if ($key && ($existing = PartnerGoodsReceipt::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        if (! is_numeric($quantity) || $this->ledger->toMilli($quantity) <= 0 || (float) $quantity > 99999999) {
            $this->fail(__('Jumlah harus lebih dari nol.'));
        }

        $milli = $this->ledger->toMilli($quantity);

        return DB::transaction(function () use ($actor, $support, $itemId, $locationId, $milli, $receivedOn, $conditionNote, $notes, $key) {
            $support = PartnerSupport::whereKey($support->id)->lockForUpdate()->firstOrFail();

            if ($support->kind !== 'goods' || $support->status !== 'recorded') {
                $this->fail(__('Hanya dukungan barang yang tercatat yang dapat diterima ke stok.'));
            }

            $item = InventoryItem::where('is_active', true)->find($itemId);

            if (! $item) {
                $this->fail(__('Barang tidak ditemukan atau tidak aktif.'));
            }

            $location = StockLocation::find($locationId);

            if (! $location || ! $location->is_active) {
                $this->fail(__('Lokasi tidak ditemukan atau tidak aktif.'));
            }

            $remaining = $this->remainingMilli($support);

            if ($milli > $remaining) {
                $this->fail(__('Jumlah melebihi sisa dukungan (:rest).', ['rest' => $this->ledger->fmt(max($remaining, 0))]));
            }

            $receipt = PartnerGoodsReceipt::create([
                'receipt_code' => $this->codes->next('GRM', 6),
                'support_id' => $support->id,
                'item_id' => $item->id,
                'location_id' => $location->id,
                'quantity' => $this->ledger->fromMilli($milli),
                'received_on' => $receivedOn,
                'condition_note' => $conditionNote ? mb_substr(trim($conditionNote), 0, 255) : null,
                'notes' => $notes ? trim($notes) : null,
                'status' => 'recorded',
                'idempotency_key' => $key,
                'received_by' => $actor->id,
            ]);

            $movement = $this->ledger->move($actor, [
                'item_id' => $item->id,
                'type' => 'in',
                'quantity' => $this->ledger->fromMilli($milli),
                'destination_location_id' => $location->id,
                'reason' => __('Dukungan mitra :support diterima (:receipt)', ['support' => $support->support_code, 'receipt' => $receipt->receipt_code]),
                'idempotency_key' => 'goods-receipt-'.$receipt->id,
                'reference_type' => 'partner_goods_receipt',
                'reference_id' => $receipt->id,
            ]);

            $receipt->update(['movement_id' => $movement->id]);

            $this->audit->record('partner_goods.received', 'inventory', [
                'actor' => $actor, 'entity_type' => 'partner_goods_receipt', 'entity_id' => $receipt->id,
                'after' => ['receipt_code' => $receipt->receipt_code, 'support_code' => $support->support_code, 'item_code' => $item->item_code, 'quantity' => $this->ledger->fromMilli($milli)],
            ]);

            return $receipt;
        });
    }

    /** Batalkan penerimaan: pergerakan Masuk di-reversal (gagal bila stoknya sudah terpakai). */
    public function cancel(User $actor, PartnerGoodsReceipt $receipt, string $reason): PartnerGoodsReceipt
    {
        $reason = trim($reason);

        if ($reason === '') {
            $this->fail(__('Alasan wajib diisi.'));
        }

        return DB::transaction(function () use ($actor, $receipt, $reason) {
            PartnerSupport::whereKey($receipt->support_id)->lockForUpdate()->firstOrFail();
            $receipt = PartnerGoodsReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if ($receipt->status !== 'recorded') {
                $this->fail(__('Penerimaan ini sudah dibatalkan.'));
            }

            $movement = InventoryMovement::findOrFail($receipt->movement_id);
            $this->ledger->reverse($actor, $movement, __('Pembatalan penerimaan :code', ['code' => $receipt->receipt_code]).': '.$reason, true);

            $receipt->update(['status' => 'reversed', 'reverse_reason' => $reason]);

            $this->audit->record('partner_goods.reversed', 'inventory', [
                'actor' => $actor, 'entity_type' => 'partner_goods_receipt', 'entity_id' => $receipt->id, 'reason' => $reason,
                'after' => ['receipt_code' => $receipt->receipt_code],
            ]);

            return $receipt;
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['goods' => [$message]]);
    }
}
