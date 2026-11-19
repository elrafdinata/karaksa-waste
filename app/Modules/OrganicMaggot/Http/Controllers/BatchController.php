<?php

namespace App\Modules\OrganicMaggot\Http\Controllers;

use App\Modules\Inventory\Models\StockLocation;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotBatchMovement;
use App\Modules\OrganicMaggot\Models\MaggotHarvest;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use App\Modules\OrganicMaggot\Services\BatchManager;
use App\Modules\OrganicMaggot\Services\MaggotStock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BatchController
{
    public function __construct(
        private BatchManager $manager,
        private MaggotStock $stock,
    ) {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $batches = MaggotBatch::query()
            ->with('location')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('batch_code', 'like', "%{$search}%")->orWhere('source', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['active', 'closed'], true), fn ($query) => $query->where('current_status', $status))
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('maggot.batches', [
            'batches' => $batches,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        return view('maggot.batch_create', [
            'locations' => StockLocation::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['nullable', 'string', 'max:150'],
            'started_at' => ['required', 'date', 'before_or_equal:today'],
            'location_id' => ['required', 'integer', Rule::exists('stock_locations', 'id')->where('is_active', true)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'started_at.required' => __('Tanggal mulai wajib diisi.'),
            'started_at.date' => __('Tanggal mulai tidak valid.'),
            'started_at.before_or_equal' => __('Tanggal mulai tidak boleh di masa depan.'),
            'location_id.required' => __('Pilih lokasi.'),
            'location_id.exists' => __('Lokasi tidak valid.'),
        ]);

        $batch = $this->manager->createBatch($request->user(), $data);

        return redirect()->route('maggot.batches.show', $batch)->with(
            'success',
            __('Batch :code dibuat.', ['code' => $batch->batch_code])
        );
    }

    public function show(MaggotBatch $batch): View
    {
        $batch->load(['location', 'creator']);

        return view('maggot.batch_show', [
            'batch' => $batch,
            'stock' => $this->stock->currentStock($batch),
            'products' => MaggotProduct::where('is_active', true)->orderBy('id')->get(),
            'harvests' => MaggotHarvest::with(['product', 'operator'])->where('batch_id', $batch->id)->orderByDesc('id')->get(),
            'movements' => MaggotBatchMovement::with(['product', 'actor'])->where('batch_id', $batch->id)->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    public function close(Request $request, MaggotBatch $batch): RedirectResponse
    {
        $this->manager->closeBatch($request->user(), $batch);

        return redirect()->route('maggot.batches.show', $batch)->with(
            'success',
            __('Batch :code ditutup.', ['code' => $batch->batch_code])
        );
    }

    public function harvest(Request $request, MaggotBatch $batch): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('maggot_products', 'id')->where('is_active', true)],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:999999999.999'],
            'harvested_at' => ['required', 'date', 'before_or_equal:today'],
        ], [
            'product_id.required' => __('Pilih produk.'),
            'product_id.exists' => __('Produk tidak valid.'),
            'quantity.required' => __('Jumlah panen wajib diisi.'),
            'quantity.numeric' => __('Jumlah panen harus berupa angka.'),
            'quantity.min' => __('Jumlah panen harus lebih dari nol.'),
            'quantity.max' => __('Jumlah panen terlalu besar.'),
            'harvested_at.required' => __('Tanggal panen wajib diisi.'),
            'harvested_at.date' => __('Tanggal panen tidak valid.'),
            'harvested_at.before_or_equal' => __('Tanggal panen tidak boleh di masa depan.'),
        ]);

        $this->manager->recordHarvest(
            $request->user(),
            $batch,
            MaggotProduct::findOrFail($data['product_id']),
            $data['quantity'],
            $data['harvested_at'],
        );

        return redirect()->route('maggot.batches.show', $batch)->with('success', __('Panen dicatat. Stok batch bertambah.'));
    }

    public function reverseHarvest(Request $request, MaggotBatch $batch, MaggotHarvest $harvest): RedirectResponse
    {
        abort_unless($harvest->batch_id === $batch->id, 404);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ]);

        $this->manager->reverseHarvest($request->user(), $harvest, $data['reason']);

        return redirect()->route('maggot.batches.show', $batch)->with('success', __('Panen di-reversal. Stok batch berkurang.'));
    }

    public function stock(): View
    {
        $rows = $this->stock->currentStock()->filter(fn ($m) => (float) $m->balance_after > 0)->values();

        $totals = $rows->groupBy('product_id')->map(fn ($group) => [
            'product' => $group->first()->product,
            'total' => $group->sum(fn ($m) => (float) $m->balance_after),
        ])->values();

        return view('maggot.stock', [
            'rows' => $rows->sortBy(fn ($m) => $m->batch->batch_code)->values(),
            'totals' => $totals,
        ]);
    }
}
