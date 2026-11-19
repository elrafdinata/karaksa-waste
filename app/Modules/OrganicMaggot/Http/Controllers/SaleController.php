<?php

namespace App\Modules\OrganicMaggot\Http\Controllers;

use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use App\Modules\OrganicMaggot\Models\MaggotSale;
use App\Modules\OrganicMaggot\Services\MaggotStock;
use App\Modules\OrganicMaggot\Services\SaleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SaleController
{
    public function __construct(
        private SaleManager $manager,
        private MaggotStock $stock,
    ) {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $sales = MaggotSale::query()
            ->with(['batch', 'product', 'operator'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('sale_code', 'like', "%{$search}%")->orWhere('buyer_name', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['recorded', 'reversed'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('maggot.sales', [
            'sales' => $sales,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        return view('maggot.sale_create', [
            'stockOptions' => $this->stock->currentStock()
                ->filter(fn ($m) => (float) $m->balance_after > 0)
                ->sortBy(fn ($m) => $m->batch->batch_code)
                ->values(),
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'buyer_name' => ['required', 'string', 'max:150'],
            'source' => ['required', 'regex:/^\d+-\d+$/'],
            'quantity' => ['required', 'numeric', 'min:0.001', 'max:999999999.999'],
            'price_per_unit' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'sold_at' => ['required', 'date', 'before_or_equal:today'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'buyer_name.required' => __('Nama pembeli wajib diisi.'),
            'source.required' => __('Pilih sumber stok.'),
            'source.regex' => __('Sumber stok tidak valid.'),
            'quantity.required' => __('Jumlah wajib diisi.'),
            'quantity.numeric' => __('Jumlah harus berupa angka.'),
            'quantity.min' => __('Jumlah harus lebih dari nol.'),
            'quantity.max' => __('Jumlah terlalu besar.'),
            'price_per_unit.required' => __('Harga per kg wajib diisi.'),
            'price_per_unit.numeric' => __('Harga harus berupa angka.'),
            'price_per_unit.min' => __('Harga harus lebih dari nol.'),
            'price_per_unit.max' => __('Harga terlalu besar.'),
            'sold_at.required' => __('Tanggal penjualan wajib diisi.'),
            'sold_at.date' => __('Tanggal penjualan tidak valid.'),
            'sold_at.before_or_equal' => __('Tanggal penjualan tidak boleh di masa depan.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        [$batchId, $productId] = array_map('intval', explode('-', $data['source']));

        $sale = $this->manager->record(
            $request->user(),
            MaggotBatch::findOrFail($batchId),
            MaggotProduct::findOrFail($productId),
            $data,
            $data['idempotency_key'],
        );

        return redirect()->route('maggot.sales.index')->with(
            'success',
            __('Penjualan :code dicatat. Stok batch berkurang.', ['code' => $sale->sale_code])
        );
    }

    public function reverse(Request $request, MaggotSale $sale): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ]);

        $this->manager->reverse($request->user(), $sale, $data['reason']);

        return redirect()->route('maggot.sales.index')->with(
            'success',
            __('Penjualan :code di-reversal. Stok dikembalikan.', ['code' => $sale->sale_code])
        );
    }
}
