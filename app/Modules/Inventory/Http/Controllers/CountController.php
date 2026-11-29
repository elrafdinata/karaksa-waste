<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Models\InventoryCount;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Models\InventoryStock;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Inventory\Services\StockCountManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CountController
{
    public function __construct(private StockCountManager $manager)
    {
    }

    public function index(): View
    {
        return view('inventory.counts', [
            'counts' => InventoryCount::with(['location', 'creator'])->withCount('lines')
                ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected', 'cancelled')")->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        $locations = StockLocation::where('is_active', true)->orderBy('name')->get();
        $location = $locations->firstWhere('id', (int) $request->query('location'));

        return view('inventory.count_create', [
            'locations' => $locations,
            'location' => $location,
            'items' => $location ? InventoryItem::where('is_active', true)->orderBy('name')->get() : collect(),
            'stocks' => $location ? InventoryStock::where('location_id', $location->id)->pluck('quantity', 'item_id') : collect(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
            'location_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array'],
        ], [
            'location_id.required' => __('Pilih lokasi.'),
            'lines.required' => __('Isi hasil hitung minimal satu barang.'),
        ]);

        $count = $this->manager->create($request->user(), (int) $data['location_id'], $data['lines'], $data['notes'] ?? null, $data['idempotency_key']);

        return redirect()->route('inventory.counts.show', $count)->with('success', __('Opname :code diajukan dan menunggu persetujuan orang lain.', ['code' => $count->count_code]));
    }

    public function show(InventoryCount $count): View
    {
        return view('inventory.count_show', ['count' => $count->load(['location', 'creator', 'reviewer', 'lines.item'])]);
    }

    public function approve(Request $request, InventoryCount $count): RedirectResponse
    {
        $this->manager->approve($request->user(), $count);

        return redirect()->route('inventory.counts.show', $count)->with('success', __('Opname :code disetujui. Selisih sudah dicatat sebagai koreksi stok.', ['code' => $count->count_code]));
    }

    public function reject(Request $request, InventoryCount $count): RedirectResponse
    {
        $this->manager->reject($request->user(), $count, $this->reason($request));

        return redirect()->route('inventory.counts.show', $count)->with('success', __('Opname :code ditolak.', ['code' => $count->count_code]));
    }

    public function cancel(Request $request, InventoryCount $count): RedirectResponse
    {
        $this->manager->cancel($request->user(), $count, $this->reason($request));

        return redirect()->route('inventory.counts.show', $count)->with('success', __('Opname :code dibatalkan.', ['code' => $count->count_code]));
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('Alasan wajib diisi.')])['reason'];
    }
}
