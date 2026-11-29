<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Models\InventoryCategory;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryMovement;
use App\Modules\Inventory\Services\StockLedger;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController
{
    public function __construct(
        private StockLedger $ledger,
        private CodeSequence $codes,
        private AuditLogger $audit,
    ) {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $category = (int) $request->query('category', 0);
        $low = $request->boolean('low');

        $items = InventoryItem::query()
            ->with('category')
            ->withSum('stocks as total_stock', 'quantity')
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%")))
            ->when($category > 0, fn ($q) => $q->where('category_id', $category))
            ->when($low, fn ($q) => $q->where('min_stock', '>', 0)
                ->whereRaw('(SELECT COALESCE(SUM(s.quantity), 0) FROM inventory_stocks s WHERE s.item_id = inventory_items.id) <= inventory_items.min_stock'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('inventory.index', [
            'items' => $items,
            'categories' => InventoryCategory::orderBy('code')->get(),
            'search' => $search,
            'category' => $category,
            'low' => $low,
            'lowCount' => InventoryItem::where('is_active', true)->where('min_stock', '>', 0)
                ->whereRaw('(SELECT COALESCE(SUM(s.quantity), 0) FROM inventory_stocks s WHERE s.item_id = inventory_items.id) <= inventory_items.min_stock')->count(),
        ]);
    }

    public function create(): View
    {
        return view('inventory.item_create', [
            'categories' => InventoryCategory::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', Rule::exists('inventory_categories', 'id')->where('is_active', true)],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'category_id.required' => __('Pilih kategori.'),
            'category_id.exists' => __('Kategori tidak aktif.'),
            'name.required' => __('Nama barang wajib diisi.'),
            'unit.required' => __('Satuan wajib diisi.'),
            'min_stock.numeric' => __('Stok minimum harus berupa angka.'),
            'min_stock.min' => __('Stok minimum tidak boleh negatif.'),
        ]);

        $category = InventoryCategory::findOrFail($data['category_id']);

        $item = InventoryItem::create([
            'item_code' => $this->codes->next($category->code, 4),
            'category_id' => $category->id,
            'name' => trim($data['name']),
            'unit' => trim($data['unit']),
            'description' => $data['description'] ?? null,
            'min_stock' => $data['min_stock'] ?? 0,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        $this->audit->record('inventory.item.created', 'inventory', [
            'actor' => $request->user(),
            'entity_type' => 'inventory_item',
            'entity_id' => $item->id,
            'after' => ['item_code' => $item->item_code, 'name' => $item->name, 'unit' => $item->unit],
        ]);

        return redirect()->route('inventory.items.show', $item)->with('success', __('Barang :code dibuat.', ['code' => $item->item_code]));
    }

    public function show(InventoryItem $item): View
    {
        return view('inventory.item_show', [
            'item' => $item->load('category'),
            'stocks' => $this->ledger->stocksFor($item->id),
            'movements' => InventoryMovement::with(['source', 'destination', 'actor'])->where('item_id', $item->id)->orderByDesc('id')->paginate(15),
        ]);
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'min_stock' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => __('Nama barang wajib diisi.'),
            'min_stock.numeric' => __('Stok minimum harus berupa angka.'),
            'min_stock.min' => __('Stok minimum tidak boleh negatif.'),
        ]);

        $before = ['name' => $item->name, 'min_stock' => (string) $item->min_stock, 'is_active' => $item->is_active];

        $item->update([
            'name' => trim($data['name']),
            'min_stock' => $data['min_stock'] ?? 0,
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] === '1',
        ]);

        $this->audit->record('inventory.item.updated', 'inventory', [
            'actor' => $request->user(),
            'entity_type' => 'inventory_item',
            'entity_id' => $item->id,
            'before' => $before,
            'after' => ['name' => $item->name, 'min_stock' => (string) $item->min_stock, 'is_active' => $item->is_active],
        ]);

        return redirect()->route('inventory.items.show', $item)->with('success', __('Barang diperbarui.'));
    }
}
