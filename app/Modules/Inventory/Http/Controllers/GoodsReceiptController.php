<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\PartnerGoodsReceipt;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Services\GoodsReceiptManager;
use App\Modules\Partnership\Models\PartnerSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoodsReceiptController
{
    public function __construct(private GoodsReceiptManager $manager)
    {
    }

    public function index(): View
    {
        $supports = PartnerSupport::with('partnership.partner')
            ->where('kind', 'goods')->where('status', 'recorded')->orderBy('received_on')->get()
            ->map(function ($s) {
                $s->received_milli = $this->manager->receivedMilli($s->id);
                $s->remaining_milli = $this->manager->remainingMilli($s);

                return $s;
            });

        return view('inventory.partner_goods', [
            'pending' => $supports->filter(fn ($s) => $s->remaining_milli > 0)->values(),
            'receipts' => PartnerGoodsReceipt::with(['support.partnership.partner', 'item', 'location', 'receiver'])->orderByDesc('id')->limit(20)->get(),
            'items' => InventoryItem::where('is_active', true)->orderBy('name')->get(),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function receive(Request $request, PartnerSupport $support): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
            'item_id' => ['required', 'integer'],
            'location_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:99999999'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'condition_note' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'item_id.required' => __('Pilih barang.'),
            'location_id.required' => __('Pilih lokasi.'),
            'quantity.required' => __('Jumlah wajib diisi.'),
            'quantity.numeric' => __('Jumlah harus berupa angka.'),
            'quantity.min' => __('Jumlah harus lebih dari nol.'),
            'received_on.required' => __('Tanggal penerimaan wajib diisi.'),
            'received_on.date' => __('Tanggal penerimaan tidak valid.'),
            'received_on.before_or_equal' => __('Tanggal penerimaan tidak boleh di masa depan.'),
        ]);

        $receipt = $this->manager->receive($request->user(), $support, (int) $data['item_id'], (int) $data['location_id'], $data['quantity'], $data['received_on'], $data['condition_note'] ?? null, $data['notes'] ?? null, $data['idempotency_key']);

        return redirect()->route('inventory.partner_goods.index')->with('success', __('Penerimaan :code dicatat. Stok bertambah.', ['code' => $receipt->receipt_code]));
    }

    public function cancel(Request $request, PartnerGoodsReceipt $receipt): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('Alasan wajib diisi.')]);

        $this->manager->cancel($request->user(), $receipt, $data['reason']);

        return redirect()->route('inventory.partner_goods.index')->with('success', __('Penerimaan :code dibatalkan.', ['code' => $receipt->receipt_code]));
    }
}
