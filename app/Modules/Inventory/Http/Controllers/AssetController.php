<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Modules\Inventory\Models\AssetLoan;
use App\Modules\Inventory\Models\InventoryAsset;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\AssetManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController
{
    public function __construct(private AssetManager $manager)
    {
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');

        return view('inventory.assets', [
            'assets' => InventoryAsset::with('item')
                ->when(is_string($status) && isset(InventoryAsset::statusLabels()[$status]), fn ($q) => $q->where('status', $status))
                ->orderBy('asset_tag')->paginate(20)->withQueryString(),
            'openLoans' => AssetLoan::where('status', 'loaned')->get()->keyBy('asset_id'),
            'loans' => AssetLoan::with('asset.item')->orderByDesc('id')->limit(15)->get(),
            'items' => InventoryItem::where('is_active', true)->orderBy('name')->get(),
            'status' => is_string($status) ? $status : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer'],
            'condition' => ['required', Rule::in(array_keys(InventoryAsset::conditionLabels()))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['item_id.required' => __('Pilih barang.'), 'condition.required' => __('Pilih kondisi.'), 'condition.in' => __('Kondisi tidak dikenal.')]);

        $asset = $this->manager->create($request->user(), (int) $data['item_id'], $data['condition'], $data['notes'] ?? null);

        return redirect()->route('inventory.assets.index')->with('success', __('Aset :tag didaftarkan.', ['tag' => $asset->asset_tag]));
    }

    public function checkout(Request $request, InventoryAsset $asset): RedirectResponse
    {
        $data = $request->validate([
            'borrower_name' => ['required', 'string', 'max:100'],
            'expected_return_on' => ['required', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'borrower_name.required' => __('Nama peminjam wajib diisi.'),
            'expected_return_on.required' => __('Tanggal estimasi kembali wajib diisi.'),
            'expected_return_on.date' => __('Tanggal estimasi kembali tidak valid.'),
            'expected_return_on.after_or_equal' => __('Tanggal estimasi kembali tidak boleh sebelum hari ini.'),
        ]);

        $loan = $this->manager->checkout($request->user(), $asset, $data['borrower_name'], $data['expected_return_on'], $data['notes'] ?? null);

        return redirect()->route('inventory.assets.index')->with('success', __('Peminjaman :code dicatat.', ['code' => $loan->loan_code]));
    }

    public function return(Request $request, AssetLoan $loan): RedirectResponse
    {
        $data = $request->validate([
            'condition_after' => ['required', Rule::in(array_keys(InventoryAsset::conditionLabels()))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['condition_after.required' => __('Pilih kondisi saat kembali.'), 'condition_after.in' => __('Kondisi tidak dikenal.')]);

        $this->manager->return($request->user(), $loan, $data['condition_after'], $data['notes'] ?? null);

        return redirect()->route('inventory.assets.index')->with('success', __('Pengembalian :code dicatat.', ['code' => $loan->loan_code]));
    }

    public function status(Request $request, InventoryAsset $asset): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['available', 'repair', 'retired'])],
            'reason' => ['required', 'string', 'max:500'],
        ], ['status.required' => __('Pilih status.'), 'status.in' => __('Status tidak dikenal.'), 'reason.required' => __('Alasan wajib diisi.')]);

        $this->manager->setStatus($request->user(), $asset, $data['status'], $data['reason']);

        return redirect()->route('inventory.assets.index')->with('success', __('Status aset :tag diperbarui.', ['tag' => $asset->asset_tag]));
    }
}
