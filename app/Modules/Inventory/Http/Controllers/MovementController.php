<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Services\StockLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MovementController
{
    public function __construct(private StockLedger $ledger)
    {
    }

    public function index(Request $request): View
    {
        $type = $request->query('type');
        $search = $request->string('q')->trim()->toString();

        $movements = InventoryMovement::query()
            ->with(['item', 'source', 'destination', 'actor'])
            ->when(is_string($type) && isset(InventoryMovement::typeLabels()[$type]), fn ($q) => $q->where('movement_type', $type))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('movement_code', 'like', "%{$search}%")
                ->orWhereHas('item', fn ($i) => $i->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%"))))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $reversed = InventoryMovement::whereIn('reversal_of', $movements->pluck('id'))->pluck('id', 'reversal_of');

        return view('inventory.movements', [
            'movements' => $movements,
            'reversed' => $reversed,
            'type' => is_string($type) ? $type : null,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        return view('inventory.movement_create', [
            'items' => InventoryItem::where('is_active', true)->orderBy('name')->get(),
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
            'selectedItem' => (int) $request->query('item', 0),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
            'item_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(['in', 'out', 'transfer', 'damaged', 'lost', 'adjust_in', 'adjust_out'])],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:99999999'],
            'source_location_id' => ['nullable', 'integer'],
            'destination_location_id' => ['nullable', 'integer'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], [
            'item_id.required' => __('Pilih barang.'),
            'type.required' => __('Pilih jenis pergerakan.'),
            'type.in' => __('Jenis pergerakan tidak dikenal.'),
            'quantity.required' => __('Jumlah wajib diisi.'),
            'quantity.numeric' => __('Jumlah harus berupa angka.'),
            'quantity.min' => __('Jumlah harus lebih dari nol.'),
        ]);

        $movement = $this->ledger->move($request->user(), $data);

        return redirect()->route('inventory.items.show', $movement->item_id)
            ->with('success', __('Pergerakan :code dicatat.', ['code' => $movement->movement_code]));
    }

    public function reverse(Request $request, InventoryMovement $movement): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], ['reason.required' => __('Alasan wajib diisi.')]);

        $reversal = $this->ledger->reverse($request->user(), $movement, $data['reason']);

        return redirect()->route('inventory.movements.index')->with('success', __('Reversal :code dicatat.', ['code' => $reversal->movement_code]));
    }
}
