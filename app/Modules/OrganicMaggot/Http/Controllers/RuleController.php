<?php

namespace App\Modules\OrganicMaggot\Http\Controllers;

use App\Modules\OrganicMaggot\Models\MaggotConversionRule;
use App\Modules\OrganicMaggot\Services\ConversionRuleManager;
use App\Modules\WasteSorting\Models\WasteCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RuleController
{
    public function __construct(private ConversionRuleManager $manager)
    {
    }

    public function index(): View
    {
        $categories = WasteCategory::query()
            ->where('classification', 'organik')
            ->with('maggotRules')
            ->orderBy('name')
            ->get();

        return view('maggot.rules', ['categories' => $categories]);
    }

    public function show(WasteCategory $category): View
    {
        abort_unless($category->classification === 'organik', 404);

        $rules = MaggotConversionRule::with(['creator', 'approver'])
            ->where('waste_category_id', $category->id)
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();

        return view('maggot.rule_show', ['category' => $category, 'rules' => $rules]);
    }

    public function store(Request $request, WasteCategory $category): RedirectResponse
    {
        abort_unless($category->classification === 'organik', 404);

        $data = $request->validate([
            'credit_per_unit' => ['required', 'numeric', 'min:0.001', 'max:999999999'],
            'effective_from' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'credit_per_unit.required' => __('Nilai konversi wajib diisi.'),
            'credit_per_unit.numeric' => __('Nilai konversi harus berupa angka.'),
            'credit_per_unit.min' => __('Nilai konversi harus lebih dari nol.'),
            'credit_per_unit.max' => __('Nilai konversi terlalu besar.'),
            'effective_from.required' => __('Tanggal berlaku wajib diisi.'),
            'effective_from.date' => __('Tanggal berlaku tidak valid.'),
            'effective_from.after_or_equal' => __('Tanggal berlaku tidak boleh sebelum hari ini.'),
        ]);

        $this->manager->createDraft($request->user(), $category, $data);

        return redirect()->route('maggot.rules.show', $category)
            ->with('success', __('Draft aturan konversi disimpan. Aturan baru berlaku setelah disetujui.'));
    }

    public function approve(Request $request, WasteCategory $category, MaggotConversionRule $rule): RedirectResponse
    {
        abort_unless($rule->waste_category_id === $category->id, 404);

        $this->manager->approve($request->user(), $rule);

        return redirect()->route('maggot.rules.show', $category)->with('success', __('Aturan konversi disetujui.'));
    }

    public function discard(Request $request, WasteCategory $category, MaggotConversionRule $rule): RedirectResponse
    {
        abort_unless($rule->waste_category_id === $category->id, 404);

        $this->manager->discard($request->user(), $rule);

        return redirect()->route('maggot.rules.show', $category)->with('success', __('Draft aturan konversi dibatalkan.'));
    }
}
