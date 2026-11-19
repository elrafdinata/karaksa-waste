<?php

namespace App\Modules\WasteSorting\Http\Controllers;

use App\Modules\WasteSorting\Models\WasteCategory;
use App\Modules\WasteSorting\Models\WasteRate;
use App\Modules\WasteSorting\Services\RateManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WasteRateController
{
    public function __construct(private RateManager $manager)
    {
    }

    public function index(): View
    {
        $categories = WasteCategory::query()
            ->with('rates')
            ->orderByRaw("FIELD(classification, 'bernilai', 'organik', 'residu', 'b3_khusus')")
            ->orderBy('name')
            ->get();

        return view('waste_rates.index', ['categories' => $categories]);
    }

    public function show(WasteCategory $category): View
    {
        $category->load(['rates' => fn ($query) => $query
            ->with(['creator', 'approver'])
            ->orderByDesc('effective_from')
            ->orderByDesc('id')]);

        return view('waste_rates.show', ['category' => $category]);
    }

    public function store(Request $request, WasteCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'rate' => ['required', 'numeric', 'min:0.01', 'max:9999999999999'],
            'effective_from' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'rate.required' => __('Nilai tarif wajib diisi.'),
            'rate.numeric' => __('Nilai tarif harus berupa angka.'),
            'rate.min' => __('Nilai tarif harus lebih dari nol.'),
            'rate.max' => __('Nilai tarif terlalu besar.'),
            'effective_from.required' => __('Tanggal berlaku wajib diisi.'),
            'effective_from.date' => __('Tanggal berlaku tidak valid.'),
            'effective_from.after_or_equal' => __('Tanggal berlaku tidak boleh sebelum hari ini.'),
        ]);

        $this->manager->createDraft($request->user(), $category, $data);

        return redirect()->route('waste-rates.show', $category)
            ->with('success', __('Draft tarif disimpan. Tarif baru berlaku setelah disetujui.'));
    }

    public function approve(Request $request, WasteCategory $category, WasteRate $rate): RedirectResponse
    {
        abort_unless($rate->waste_category_id === $category->id, 404);

        $this->manager->approve($request->user(), $rate);

        return redirect()->route('waste-rates.show', $category)
            ->with('success', __('Tarif disetujui.'));
    }

    public function discard(Request $request, WasteCategory $category, WasteRate $rate): RedirectResponse
    {
        abort_unless($rate->waste_category_id === $category->id, 404);

        $this->manager->discard($request->user(), $rate);

        return redirect()->route('waste-rates.show', $category)
            ->with('success', __('Draft tarif dibatalkan.'));
    }

    public function createCategory(): View
    {
        return view('waste_rates.category_create');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'regex:/^[a-z0-9_]{2,30}$/', 'unique:waste_categories,code'],
            'name' => ['required', 'string', 'max:100'],
            'classification' => ['required', 'in:bernilai,organik,residu,b3_khusus'],
            'unit' => ['required', 'in:kg,liter'],
        ], [
            'code.required' => __('Kode wajib diisi.'),
            'code.regex' => __('Kode hanya boleh huruf kecil, angka, dan garis bawah (2–30 karakter).'),
            'code.unique' => __('Kode sudah dipakai.'),
            'name.required' => __('Nama kategori wajib diisi.'),
            'classification.required' => __('Pilih klasifikasi.'),
            'classification.in' => __('Klasifikasi tidak valid.'),
            'unit.required' => __('Pilih satuan.'),
            'unit.in' => __('Satuan tidak valid.'),
        ]);

        $category = $this->manager->createCategory($request->user(), $data);

        return redirect()->route('waste-rates.show', $category)->with(
            'success',
            __('Kategori :name ditambahkan. Atur tarifnya dengan membuat draft tarif di bawah.', ['name' => $category->name])
        );
    }

    public function editCategory(WasteCategory $category): View
    {
        return view('waste_rates.category', ['category' => $category]);
    }

    public function updateCategory(Request $request, WasteCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => __('Nama kategori wajib diisi.'),
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $this->manager->updateCategory($request->user(), $category, $data);

        return redirect()->route('waste-rates.index')
            ->with('success', __('Kategori :name diperbarui.', ['name' => $category->name]));
    }
}
