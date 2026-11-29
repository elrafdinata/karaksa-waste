<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Models\InventoryCategory;
use App\Modules\Inventory\Models\InventoryStock;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(): View
    {
        $stockByLocation = InventoryStock::where('quantity', '>', 0)->selectRaw('location_id, COUNT(*) AS n')->groupBy('location_id')->pluck('n', 'location_id');

        return view('inventory.settings', [
            'categories' => InventoryCategory::orderBy('code')->get(),
            'locations' => StockLocation::orderBy('name')->get(),
            'stockByLocation' => $stockByLocation,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[A-Z]{2,6}$/', 'unique:inventory_categories,code'],
            'name' => ['required', 'string', 'max:100'],
        ], [
            'code.required' => __('Kode kategori wajib diisi.'),
            'code.regex' => __('Kode kategori 2 sampai 6 huruf besar.'),
            'code.unique' => __('Kode kategori sudah dipakai.'),
            'name.required' => __('Nama kategori wajib diisi.'),
        ]);

        $category = InventoryCategory::create(['code' => $data['code'], 'name' => trim($data['name']), 'is_active' => true]);

        $this->audit->record('inventory.category.created', 'inventory', [
            'actor' => $request->user(), 'entity_type' => 'inventory_category', 'entity_id' => $category->id,
            'after' => ['code' => $category->code, 'name' => $category->name],
        ]);

        return redirect()->route('inventory.settings')->with('success', __('Kategori ditambahkan.'));
    }

    public function toggleCategory(Request $request, InventoryCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        $this->audit->record('inventory.category.toggled', 'inventory', [
            'actor' => $request->user(), 'entity_type' => 'inventory_category', 'entity_id' => $category->id,
            'after' => ['is_active' => $category->is_active],
        ]);

        return redirect()->route('inventory.settings')->with('success', __('Status kategori diperbarui.'));
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']], ['name.required' => __('Nama lokasi wajib diisi.')]);

        $name = trim($data['name']);
        $base = Str::slug($name, '_') ?: 'lokasi';
        $code = $base;
        $n = 2;

        while (StockLocation::where('code', $code)->exists()) {
            $code = $base.'_'.$n++;
        }

        $location = StockLocation::create(['code' => $code, 'name' => $name, 'is_active' => true]);

        $this->audit->record('inventory.location.created', 'inventory', [
            'actor' => $request->user(), 'entity_type' => 'stock_location', 'entity_id' => $location->id,
            'after' => ['code' => $location->code, 'name' => $location->name],
        ]);

        return redirect()->route('inventory.settings')->with('success', __('Lokasi ditambahkan.'));
    }

    public function toggleLocation(Request $request, StockLocation $location): RedirectResponse
    {
        // Lokasi yang masih memiliki stok tidak boleh dinonaktifkan (Spesifikasi 4.9).
        if ($location->is_active && InventoryStock::where('location_id', $location->id)->where('quantity', '>', 0)->exists()) {
            throw ValidationException::withMessages(['location' => [__('Lokasi yang masih memiliki stok tidak dapat dinonaktifkan.')]]);
        }

        $location->update(['is_active' => ! $location->is_active]);

        $this->audit->record('inventory.location.toggled', 'inventory', [
            'actor' => $request->user(), 'entity_type' => 'stock_location', 'entity_id' => $location->id,
            'after' => ['is_active' => $location->is_active],
        ]);

        return redirect()->route('inventory.settings')->with('success', __('Status lokasi diperbarui.'));
    }
}
