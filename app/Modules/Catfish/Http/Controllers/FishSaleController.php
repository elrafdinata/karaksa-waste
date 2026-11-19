<?php

namespace App\Modules\Catfish\Http\Controllers;

use App\Modules\Catfish\Models\FishHarvest;
use App\Modules\Catfish\Models\FishSale;
use App\Modules\Catfish\Services\FishSaleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FishSaleController
{
    public function __construct(private FishSaleManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();
        $status = $request->query('status');

        $sales = FishSale::query()
            ->with(['harvest.pond', 'operator'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($w) use ($search) {
                    $w->where('sale_code', 'like', "%{$search}%")->orWhere('buyer_name', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['recorded', 'reversed'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('catfish.sales', [
            'sales' => $sales,
            'search' => $search,
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function create(): View
    {
        $harvests = FishHarvest::with('pond')
            ->withSum(['sales as sold_total' => fn ($query) => $query->where('status', 'recorded')], 'weight_kg')
            ->where('status', 'recorded')
            ->orderByDesc('harvested_on')
            ->orderByDesc('id')
            ->get()
            ->map(function (FishHarvest $harvest) {
                $harvest->remaining_kg = (float) $harvest->weight_kg - (float) $harvest->sold_total;

                return $harvest;
            })
            ->filter(fn (FishHarvest $harvest) => $harvest->remaining_kg > 0)
            ->values();

        return view('catfish.sale_create', [
            'harvests' => $harvests,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'harvest_id' => ['required', 'integer', Rule::exists('fish_harvests', 'id')->where('status', 'recorded')],
            'buyer_name' => ['required', 'string', 'max:150'],
            'weight_kg' => ['required', 'numeric', 'min:0.001', 'max:999999999.999'],
            'price_per_kg' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'sold_at' => ['required', 'date', 'before_or_equal:today'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ], [
            'harvest_id.required' => __('Pilih hasil panen.'),
            'harvest_id.exists' => __('Hasil panen tidak valid.'),
            'buyer_name.required' => __('Nama pembeli wajib diisi.'),
            'weight_kg.required' => __('Berat wajib diisi.'),
            'weight_kg.numeric' => __('Berat harus berupa angka.'),
            'weight_kg.min' => __('Berat harus lebih dari nol.'),
            'weight_kg.max' => __('Berat terlalu besar.'),
            'price_per_kg.required' => __('Harga per kg wajib diisi.'),
            'price_per_kg.numeric' => __('Harga harus berupa angka.'),
            'price_per_kg.min' => __('Harga harus lebih dari nol.'),
            'price_per_kg.max' => __('Harga terlalu besar.'),
            'sold_at.required' => __('Tanggal penjualan wajib diisi.'),
            'sold_at.date' => __('Tanggal penjualan tidak valid.'),
            'sold_at.before_or_equal' => __('Tanggal penjualan tidak boleh di masa depan.'),
            'idempotency_key.required' => __('Formulir tidak valid. Muat ulang halaman lalu coba lagi.'),
        ]);

        $sale = $this->manager->record(
            $request->user(),
            FishHarvest::findOrFail($data['harvest_id']),
            $data,
            $data['idempotency_key'],
        );

        return redirect()->route('catfish.sales.index')->with(
            'success',
            __('Penjualan :code dicatat.', ['code' => $sale->sale_code])
        );
    }

    public function reverse(Request $request, FishSale $sale): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => __('Alasan wajib diisi.'),
        ]);

        $this->manager->reverse($request->user(), $sale, $data['reason']);

        return redirect()->route('catfish.sales.index')->with(
            'success',
            __('Penjualan :code di-reversal.', ['code' => $sale->sale_code])
        );
    }
}
