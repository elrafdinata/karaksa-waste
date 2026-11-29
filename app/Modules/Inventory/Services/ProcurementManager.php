<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Finance\Models\Budget;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\Purchase;
use App\Modules\Inventory\Models\PurchaseReceipt;
use App\Modules\Inventory\Models\PurchaseReceiptItem;
use App\Modules\Inventory\Models\PurchaseRequest;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Partnership\Models\Partnership;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengadaan: permintaan → pemeriksaan anggaran → persetujuan orang lain → pembelian → penerimaan barang.
 * Persetujuan dan pembelian TIDAK menambah stok; stok bertambah hanya saat penerimaan (lewat StockLedger).
 * Pengeluaran kas dicatat lewat tombol "Catat ke kas" (CashLinker, sumber `purchase`).
 * Urutan kunci baris: permintaan → pembelian → (StockLedger: barang → stok).
 */
class ProcurementManager
{
    public function __construct(
        private StockLedger $ledger,
        private CodeSequence $codes,
        private AuditLogger $audit,
        private \App\Modules\Notifications\Services\Notifier $notifier,
    ) {
    }

    /**
     * @param  array<int, array{item_id?: mixed, quantity?: mixed, estimated_price?: mixed}>  $rows
     */
    public function createRequest(User $actor, string $module, string $purpose, array $rows, ?string $key): PurchaseRequest
    {
        $result = $this->performCreateRequest($actor, $module, $purpose, $rows, $key);

        if ($result->wasRecentlyCreated) {
            $this->notifier->toPermission('inventory.approve', 'inventory', __('Permintaan pengadaan :code menunggu persetujuan', ['code' => $result->request_code]), [
                'body' => $purpose, 'url' => route('inventory.procurement.show', $result->id, false),
                'exclude' => $actor, 'group_key' => 'procurement-pending', 'source_type' => 'purchase_request', 'source_id' => $result->id,
            ]);
        }

        return $result;
    }

    private function performCreateRequest(User $actor, string $module, string $purpose, array $rows, ?string $key): PurchaseRequest
    {
        if ($key && ($existing = PurchaseRequest::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        if (! isset(Partnership::modules()[$module])) {
            $this->fail(__('Pilih modul tujuan.'));
        }

        $purpose = trim($purpose);

        if ($purpose === '') {
            $this->fail(__('Tujuan permintaan wajib diisi.'));
        }

        $lines = [];

        foreach ($rows as $row) {
            $itemId = (int) ($row['item_id'] ?? 0);

            if ($itemId === 0 && trim((string) ($row['quantity'] ?? '')) === '') {
                continue; // baris kosong dilewati
            }

            $qty = $row['quantity'] ?? null;
            $price = $row['estimated_price'] ?? 0;

            if ($itemId === 0 || ! is_numeric($qty) || $this->ledger->toMilli($qty) <= 0 || (float) $qty > 99999999) {
                $this->fail(__('Setiap baris butuh barang dan jumlah lebih dari nol.'));
            }

            if ($price === '' || $price === null) {
                $price = 0;
            }

            if (! is_numeric($price) || (float) $price < 0 || (float) $price > 99999999999) {
                $this->fail(__('Harga perkiraan harus berupa angka tidak negatif.'));
            }

            if (isset($lines[$itemId])) {
                $this->fail(__('Satu barang hanya boleh muncul sekali dalam permintaan.'));
            }

            $lines[$itemId] = ['quantity' => $this->ledger->fromMilli($this->ledger->toMilli($qty)), 'estimated_price' => number_format((float) $price, 2, '.', '')];
        }

        if ($lines === []) {
            $this->fail(__('Tambahkan minimal satu barang.'));
        }

        return DB::transaction(function () use ($actor, $module, $purpose, $lines, $key) {
            $items = InventoryItem::whereIn('id', array_keys($lines))->where('is_active', true)->count();

            if ($items !== count($lines)) {
                $this->fail(__('Barang tidak ditemukan atau tidak aktif.'));
            }

            $request = PurchaseRequest::create([
                'request_code' => $this->codes->next('PRQ', 6),
                'module' => $module,
                'purpose' => $purpose,
                'status' => 'pending',
                'idempotency_key' => $key,
                'requested_by' => $actor->id,
            ]);

            foreach ($lines as $itemId => $l) {
                $request->items()->create(['item_id' => $itemId] + $l);
            }

            $this->audit->record('procurement.request.created', 'inventory', [
                'actor' => $actor, 'entity_type' => 'purchase_request', 'entity_id' => $request->id,
                'after' => ['request_code' => $request->request_code, 'module' => $module, 'lines' => count($lines)],
            ]);

            return $request;
        });
    }

    /**
     * Pemeriksaan anggaran (informasi, tidak memblokir): anggaran modul untuk tahun permintaan,
     * perkiraan permintaan lain yang sudah disetujui, dan perkiraan permintaan ini.
     *
     * @return array{year: int, budget: ?string, committed: string, estimate: string, remaining: ?string}
     */
    public function budgetReview(PurchaseRequest $request): array
    {
        $year = (int) $request->created_at->format('Y');
        $budget = Budget::where('module', $request->module)->where('year', $year)->value('amount');

        $sum = fn ($ids) => (string) DB::table('purchase_request_items')->whereIn('request_id', $ids)
            ->selectRaw('COALESCE(SUM(quantity * estimated_price), 0) AS total')->value('total');

        $otherIds = PurchaseRequest::where('module', $request->module)
            ->whereYear('created_at', $year)
            ->whereIn('status', ['approved', 'purchased', 'completed'])
            ->where('id', '!=', $request->id)->pluck('id');

        $committed = $otherIds->isEmpty() ? '0' : $sum($otherIds);
        $estimate = $sum([$request->id]);

        return [
            'year' => $year,
            'budget' => $budget === null ? null : (string) $budget,
            'committed' => $committed,
            'estimate' => $estimate,
            'remaining' => $budget === null ? null : (string) ((float) $budget - (float) $committed - (float) $estimate),
        ];
    }

    public function approve(User $actor, PurchaseRequest $request): PurchaseRequest
    {
        $result = $this->performApprove($actor, $request);

        $this->tell($result->requested_by, $actor, $result, __('Permintaan pengadaan :code disetujui', ['code' => $result->request_code]));

        return $result;
    }

    private function performApprove(User $actor, PurchaseRequest $request): PurchaseRequest
    {
        return DB::transaction(function () use ($actor, $request) {
            $request = PurchaseRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($request->status !== 'pending') {
                $this->fail(__('Hanya permintaan yang menunggu persetujuan yang dapat disetujui.'));
            }

            if ((int) $request->requested_by === (int) $actor->id) {
                $this->fail(__('Pembuat permintaan tidak dapat menyetujui permintaannya sendiri.'));
            }

            $request->approvals()->create(['approver_id' => $actor->id, 'decision' => 'approve', 'decided_at' => now()]);
            $request->update(['status' => 'approved']);

            $this->audit->record('procurement.request.approved', 'inventory', [
                'actor' => $actor, 'entity_type' => 'purchase_request', 'entity_id' => $request->id,
                'after' => ['request_code' => $request->request_code],
            ]);

            return $request;
        });
    }

    public function reject(User $actor, PurchaseRequest $request, string $reason): PurchaseRequest
    {
        $result = $this->performReject($actor, $request, $reason);

        $this->tell($result->requested_by, $actor, $result, __('Permintaan pengadaan :code ditolak', ['code' => $result->request_code]), $reason, 'warning');

        return $result;
    }

    private function performReject(User $actor, PurchaseRequest $request, string $reason): PurchaseRequest
    {
        $reason = $this->needReason($reason);

        return DB::transaction(function () use ($actor, $request, $reason) {
            $request = PurchaseRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($request->status !== 'pending') {
                $this->fail(__('Hanya permintaan yang menunggu persetujuan yang dapat ditolak.'));
            }

            if ((int) $request->requested_by === (int) $actor->id) {
                $this->fail(__('Pembuat permintaan tidak dapat menolak permintaannya sendiri. Gunakan Batalkan.'));
            }

            $request->approvals()->create(['approver_id' => $actor->id, 'decision' => 'reject', 'reason' => $reason, 'decided_at' => now()]);
            $request->update(['status' => 'rejected']);

            $this->audit->record('procurement.request.rejected', 'inventory', [
                'actor' => $actor, 'entity_type' => 'purchase_request', 'entity_id' => $request->id, 'reason' => $reason,
                'after' => ['request_code' => $request->request_code],
            ]);

            return $request;
        });
    }

    /** Batalkan permintaan yang belum dibeli. */
    public function cancel(User $actor, PurchaseRequest $request, string $reason): PurchaseRequest
    {
        $reason = $this->needReason($reason);

        return DB::transaction(function () use ($actor, $request, $reason) {
            $request = PurchaseRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! in_array($request->status, ['pending', 'approved'], true)) {
                $this->fail(__('Hanya permintaan yang belum dibeli yang dapat dibatalkan.'));
            }

            $request->update(['status' => 'cancelled', 'cancel_reason' => $reason]);

            $this->audit->record('procurement.request.cancelled', 'inventory', [
                'actor' => $actor, 'entity_type' => 'purchase_request', 'entity_id' => $request->id, 'reason' => $reason,
                'after' => ['request_code' => $request->request_code],
            ]);

            return $request;
        });
    }

    public function recordPurchase(User $actor, PurchaseRequest $request, string $vendor, string $purchasedOn, string|float $total, ?string $evidence, ?string $key): Purchase
    {
        if ($key && ($existing = Purchase::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        $vendor = trim($vendor);

        if ($vendor === '') {
            $this->fail(__('Nama penyedia wajib diisi.'));
        }

        if (! is_numeric($total) || (float) $total < 0.01 || (float) $total > 99999999999) {
            $this->fail(__('Total pembelian harus lebih dari nol.'));
        }

        return DB::transaction(function () use ($actor, $request, $vendor, $purchasedOn, $total, $evidence, $key) {
            $request = PurchaseRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($request->status !== 'approved') {
                $this->fail(__('Hanya permintaan yang sudah disetujui yang dapat dibeli.'));
            }

            $purchase = Purchase::create([
                'purchase_code' => $this->codes->next('PBL', 6),
                'request_id' => $request->id,
                'vendor' => $vendor,
                'purchased_on' => $purchasedOn,
                'total_amount' => number_format((float) $total, 2, '.', ''),
                'status' => 'recorded',
                'evidence_note' => $evidence ? mb_substr(trim($evidence), 0, 255) : null,
                'idempotency_key' => $key,
                'created_by' => $actor->id,
            ]);

            $request->update(['status' => 'purchased']);

            $this->audit->record('procurement.purchase.recorded', 'inventory', [
                'actor' => $actor, 'entity_type' => 'purchase', 'entity_id' => $purchase->id,
                'after' => ['purchase_code' => $purchase->purchase_code, 'request_code' => $request->request_code, 'total' => (string) $purchase->total_amount],
            ]);

            return $purchase;
        });
    }

    /** Batalkan pembelian: hanya bila belum dicatat ke kas dan belum ada penerimaan aktif. */
    public function cancelPurchase(User $actor, Purchase $purchase, string $reason): Purchase
    {
        $reason = $this->needReason($reason);

        return DB::transaction(function () use ($actor, $purchase, $reason) {
            $request = PurchaseRequest::whereKey($purchase->request_id)->lockForUpdate()->firstOrFail();
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($purchase->status !== 'recorded') {
                $this->fail(__('Pembelian ini sudah dibatalkan.'));
            }

            if ($purchase->cash_transaction_id !== null) {
                $this->fail(__('Pembelian sudah dicatat ke kas. Lakukan reversal transaksi kasnya terlebih dahulu.'));
            }

            if (PurchaseReceipt::where('purchase_id', $purchase->id)->where('status', 'recorded')->exists()) {
                $this->fail(__('Masih ada penerimaan aktif. Batalkan penerimaannya terlebih dahulu.'));
            }

            $purchase->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
            $request->update(['status' => 'approved']);

            $this->audit->record('procurement.purchase.cancelled', 'inventory', [
                'actor' => $actor, 'entity_type' => 'purchase', 'entity_id' => $purchase->id, 'reason' => $reason,
                'after' => ['purchase_code' => $purchase->purchase_code],
            ]);

            return $purchase;
        });
    }

    /**
     * Sisa jumlah yang belum diterima per barang (dipesan - penerimaan aktif).
     *
     * @return array<int, int> item_id => milli
     */
    public function remaining(PurchaseRequest $request): array
    {
        $received = DB::table('purchase_receipt_items AS i')
            ->join('purchase_receipts AS r', 'r.id', '=', 'i.receipt_id')
            ->join('purchases AS p', 'p.id', '=', 'r.purchase_id')
            ->where('p.request_id', $request->id)->where('r.status', 'recorded')
            ->selectRaw('i.item_id, SUM(i.quantity_received) AS total')->groupBy('i.item_id')->pluck('total', 'item_id');

        $out = [];

        foreach ($request->items as $l) {
            $out[$l->item_id] = $this->ledger->toMilli($l->quantity) - $this->ledger->toMilli($received[$l->item_id] ?? 0);
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $quantities  item_id => jumlah diterima (kosong/0 dilewati)
     */
    public function receive(User $actor, Purchase $purchase, int $locationId, string $receivedOn, array $quantities, ?string $notes, ?string $key): PurchaseReceipt
    {
        if ($key && ($existing = PurchaseReceipt::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        $want = [];

        foreach ($quantities as $itemId => $q) {
            if ($q === null || trim((string) $q) === '') {
                continue;
            }

            if (! is_numeric($q) || (float) $q < 0 || (float) $q > 99999999) {
                $this->fail(__('Jumlah diterima harus berupa angka tidak negatif.'));
            }

            $milli = $this->ledger->toMilli($q);

            if ($milli > 0) {
                $want[(int) $itemId] = $milli;
            }
        }

        if ($want === []) {
            $this->fail(__('Isi jumlah diterima minimal satu barang.'));
        }

        return DB::transaction(function () use ($actor, $purchase, $locationId, $receivedOn, $want, $notes, $key) {
            $request = PurchaseRequest::whereKey($purchase->request_id)->lockForUpdate()->firstOrFail();
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if ($purchase->status !== 'recorded') {
                $this->fail(__('Pembelian yang dibatalkan tidak dapat diterima.'));
            }

            $location = StockLocation::find($locationId);

            if (! $location || ! $location->is_active) {
                $this->fail(__('Lokasi tidak ditemukan atau tidak aktif.'));
            }

            $request->load('items.item');
            $remaining = $this->remaining($request);

            foreach ($want as $itemId => $milli) {
                if (! array_key_exists($itemId, $remaining)) {
                    $this->fail(__('Barang tidak termasuk dalam permintaan ini.'));
                }

                if ($milli > $remaining[$itemId]) {
                    $name = $request->items->firstWhere('item_id', $itemId)->item->name;
                    $this->fail(__('Jumlah diterima :item melebihi sisa pesanan (:rest).', ['item' => $name, 'rest' => $this->ledger->fmt($remaining[$itemId])]));
                }
            }

            $receipt = PurchaseReceipt::create([
                'receipt_code' => $this->codes->next('TRM', 6),
                'purchase_id' => $purchase->id,
                'location_id' => $location->id,
                'received_on' => $receivedOn,
                'notes' => $notes ? trim($notes) : null,
                'status' => 'recorded',
                'idempotency_key' => $key,
                'received_by' => $actor->id,
            ]);

            foreach ($want as $itemId => $milli) {
                $movement = $this->ledger->move($actor, [
                    'item_id' => $itemId,
                    'type' => 'in',
                    'quantity' => $this->ledger->fromMilli($milli),
                    'destination_location_id' => $location->id,
                    'reason' => __('Penerimaan :receipt dari pembelian :purchase', ['receipt' => $receipt->receipt_code, 'purchase' => $purchase->purchase_code]),
                    'idempotency_key' => 'receipt-'.$receipt->id.'-'.$itemId,
                    'reference_type' => 'purchase_receipt',
                    'reference_id' => $receipt->id,
                ]);

                PurchaseReceiptItem::create([
                    'receipt_id' => $receipt->id,
                    'item_id' => $itemId,
                    'quantity_received' => $this->ledger->fromMilli($milli),
                    'movement_id' => $movement->id,
                ]);
            }

            $after = $this->remaining($request->fresh('items'));

            if (collect($after)->every(fn ($m) => $m <= 0)) {
                $request->update(['status' => 'completed']);
            }

            $this->audit->record('procurement.receipt.recorded', 'inventory', [
                'actor' => $actor, 'entity_type' => 'purchase_receipt', 'entity_id' => $receipt->id,
                'after' => ['receipt_code' => $receipt->receipt_code, 'purchase_code' => $purchase->purchase_code, 'lines' => count($want)],
            ]);

            return $receipt;
        });
    }

    /** Batalkan penerimaan: pergerakan Masuk di-reversal (gagal bila stok sudah terpakai). */
    public function cancelReceipt(User $actor, PurchaseReceipt $receipt, string $reason): PurchaseReceipt
    {
        $reason = $this->needReason($reason);

        return DB::transaction(function () use ($actor, $receipt, $reason) {
            $purchase = Purchase::findOrFail($receipt->purchase_id);
            $request = PurchaseRequest::whereKey($purchase->request_id)->lockForUpdate()->firstOrFail();
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            $receipt = PurchaseReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();

            if ($receipt->status !== 'recorded') {
                $this->fail(__('Penerimaan ini sudah dibatalkan.'));
            }

            foreach ($receipt->items()->orderBy('id')->get() as $line) {
                $movement = InventoryMovement::findOrFail($line->movement_id);
                $this->ledger->reverse($actor, $movement, __('Pembatalan penerimaan :code', ['code' => $receipt->receipt_code]).': '.$reason, true);
            }

            $receipt->update(['status' => 'reversed', 'reverse_reason' => $reason]);

            if ($request->status === 'completed') {
                $request->update(['status' => 'purchased']);
            }

            $this->audit->record('procurement.receipt.reversed', 'inventory', [
                'actor' => $actor, 'entity_type' => 'purchase_receipt', 'entity_id' => $receipt->id, 'reason' => $reason,
                'after' => ['receipt_code' => $receipt->receipt_code],
            ]);

            return $receipt;
        });
    }

    private function needReason(string $reason): string
    {
        $reason = trim($reason);

        if ($reason === '') {
            $this->fail(__('Alasan wajib diisi.'));
        }

        return $reason;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['procurement' => [$message]]);
    }

    private function tell(?int $userId, User $actor, PurchaseRequest $r, string $title, ?string $body = null, string $priority = 'info'): void
    {
        if (! $userId || (int) $userId === (int) $actor->id) {
            return;
        }

        $this->notifier->toUsers(User::whereKey($userId)->get(), 'inventory', $title, [
            'body' => $body, 'priority' => $priority, 'url' => route('inventory.procurement.show', $r->id, false),
            'source_type' => 'purchase_request', 'source_id' => $r->id,
        ]);
    }
}
