<?php

namespace App\Modules\OrganicMaggot\Http\Controllers;

use App\Modules\Catfish\Models\FishPond;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use App\Modules\OrganicMaggot\Models\MaggotStockOut;
use App\Modules\OrganicMaggot\Services\MaggotStock;
use App\Modules\OrganicMaggot\Services\StockOutManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockOutController
{
    public function __construct(
        private StockOutManager $manager,
        private MaggotStock $stock,
    ) {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $kind = $request->query('kind');
        $status = $request->query('status');

        $outs = MaggotStockOut::query()
            ->with(['batch', 'product', 'operator'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('out_code', 'like', "%{$search}%")->orWhere('destination', 'like', "%{$search}%");
                });
            })
            ->when(in_array($kind, StockOutManager::KINDS, true), fn ($query) => $query->where('kind', $kind))
            ->when(in_array($status, ['recorded', 'reversed'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('maggot.stockouts', [
            'outs' => $outs,
            'search' => $search,
            'kind' => is_string($kind) ? $kind : null,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        return view('maggot.stockout_create', [
            'stockOptions' => $this->stock->currentStock()
                ->filter(fn ($m) => (float) $m->balance_after > 0)
                ->sortBy(fn ($m) => $m->batch->batch_code)
                ->values(),
            'ponds' => FishPond::where('status', 'active')->orderBy('name')->get(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'in:'.implode(',', StockOutManager::KINDS)],
            'source' => ['required', 'regex:/^\d+-\d+$/'],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:999999999.999'],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'destination' => ['nullable', 'string', 'max:150'],
            'pond_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('fish_ponds', 'id')->where('status', 'active')],
            'reason' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'kind.required' => __('Pilih jenis pencatatan.'),
            'kind.in' => __('Jenis pencatatan tidak valid.'),
            'source.required' => __('Pilih sumber stok.'),
            'source.regex' => __('Sumber stok tidak valid.'),
            'pond_id.exists' => __('Kolam tidak valid atau nonaktif.'),
            'quantity.required' => __('Jumlah wajib diisi.'),
            'quantity.numeric' => __('Jumlah harus berupa angka.'),
            'quantity.min' => __('Jumlah harus lebih dari nol.'),
            'quantity.max' => __('Jumlah terlalu besar.'),
            'occurred_on.required' => __('Tanggal wajib diisi.'),
            'occurred_on.date' => __('Tanggal tidak valid.'),
            'occurred_on.before_or_equal' => __('Tanggal tidak boleh di masa depan.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        [$batchId, $productId] = array_map('intval', explode('-', $data['source']));

        $out = $this->manager->record(
            $request->user(),
            MaggotBatch::findOrFail($batchId),
            MaggotProduct::findOrFail($productId),
            $data,
            $data['idempotency_key'],
        );

        return redirect()->route('maggot.stockouts.index')->with(
            'success',
            __('Pencatatan :code disimpan. Stok batch berkurang.', ['code' => $out->out_code])
        );
    }

    public function reverse(Request $request, MaggotStockOut $stockOut): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ]);

        $this->manager->reverse($request->user(), $stockOut, $data['reason']);

        return redirect()->route('maggot.stockouts.index')->with(
            'success',
            __('Pencatatan :code di-reversal. Stok dikembalikan.', ['code' => $stockOut->out_code])
        );
    }
}
