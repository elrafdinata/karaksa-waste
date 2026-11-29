<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Inventory\Models\AssetLoan;
use App\Modules\Inventory\Models\InventoryAsset;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Aset bertanda dan peminjamannya. Baris aset dikunci saat pinjam, kembali, atau ganti status. */
class AssetManager
{
    public function __construct(private CodeSequence $codes, private AuditLogger $audit)
    {
    }

    public function create(User $actor, int $itemId, string $condition, ?string $notes): InventoryAsset
    {
        if (! isset(InventoryAsset::conditionLabels()[$condition])) {
            $this->fail(__('Kondisi tidak dikenal.'));
        }

        $item = InventoryItem::where('is_active', true)->find($itemId);

        if (! $item) {
            $this->fail(__('Barang tidak ditemukan atau tidak aktif.'));
        }

        return DB::transaction(function () use ($actor, $item, $condition, $notes) {
            $asset = InventoryAsset::create([
                'asset_tag' => $this->codes->next('AST', 4),
                'item_id' => $item->id,
                'condition' => $condition,
                'status' => $condition === 'damaged' ? 'repair' : 'available',
                'notes' => $notes ? trim($notes) : null,
                'created_by' => $actor->id,
            ]);

            $this->audit->record('inventory.asset.created', 'inventory', [
                'actor' => $actor, 'entity_type' => 'inventory_asset', 'entity_id' => $asset->id,
                'after' => ['asset_tag' => $asset->asset_tag, 'item_id' => $item->id, 'condition' => $condition],
            ]);

            return $asset;
        });
    }

    public function checkout(User $actor, InventoryAsset $asset, string $borrower, string $expectedReturnOn, ?string $notes): AssetLoan
    {
        $borrower = trim($borrower);

        if ($borrower === '') {
            $this->fail(__('Nama peminjam wajib diisi.'));
        }

        return DB::transaction(function () use ($actor, $asset, $borrower, $expectedReturnOn, $notes) {
            $asset = InventoryAsset::whereKey($asset->id)->lockForUpdate()->firstOrFail();

            if ($asset->status !== 'available') {
                $this->fail(__('Hanya aset berstatus Tersedia yang dapat dipinjamkan.'));
            }

            $loan = AssetLoan::create([
                'loan_code' => $this->codes->next('PJM', 6),
                'asset_id' => $asset->id,
                'borrower_name' => $borrower,
                'checkout_at' => now(),
                'expected_return_on' => $expectedReturnOn,
                'condition_before' => $asset->condition,
                'status' => 'loaned',
                'notes' => $notes ? trim($notes) : null,
                'created_by' => $actor->id,
            ]);

            $asset->update(['status' => 'loaned']);

            $this->audit->record('inventory.asset.loaned', 'inventory', [
                'actor' => $actor, 'entity_type' => 'asset_loan', 'entity_id' => $loan->id,
                'after' => ['loan_code' => $loan->loan_code, 'asset_tag' => $asset->asset_tag, 'borrower' => $borrower, 'expected_return_on' => $expectedReturnOn],
            ]);

            return $loan;
        });
    }

    public function return(User $actor, AssetLoan $loan, string $conditionAfter, ?string $notes): AssetLoan
    {
        if (! isset(InventoryAsset::conditionLabels()[$conditionAfter])) {
            $this->fail(__('Kondisi tidak dikenal.'));
        }

        return DB::transaction(function () use ($actor, $loan, $conditionAfter, $notes) {
            $loan = AssetLoan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($loan->status !== 'loaned') {
                $this->fail(__('Peminjaman ini sudah dikembalikan.'));
            }

            $asset = InventoryAsset::whereKey($loan->asset_id)->lockForUpdate()->firstOrFail();

            $loan->update([
                'status' => 'returned',
                'returned_at' => now(),
                'condition_after' => $conditionAfter,
                'return_notes' => $notes ? trim($notes) : null,
                'returned_by' => $actor->id,
            ]);

            // Aset rusak otomatis masuk perbaikan (Spesifikasi 4.9).
            $asset->update(['condition' => $conditionAfter, 'status' => $conditionAfter === 'damaged' ? 'repair' : 'available']);

            $this->audit->record('inventory.asset.returned', 'inventory', [
                'actor' => $actor, 'entity_type' => 'asset_loan', 'entity_id' => $loan->id,
                'after' => ['loan_code' => $loan->loan_code, 'asset_tag' => $asset->asset_tag, 'condition_before' => $loan->condition_before, 'condition_after' => $conditionAfter],
            ]);

            return $loan;
        });
    }

    /** Ganti status di luar pinjam-kembali: available, repair, atau retired (final). Alasan wajib. */
    public function setStatus(User $actor, InventoryAsset $asset, string $status, string $reason): InventoryAsset
    {
        $reason = trim($reason);

        if ($reason === '') {
            $this->fail(__('Alasan wajib diisi.'));
        }

        if (! in_array($status, ['available', 'repair', 'retired'], true)) {
            $this->fail(__('Status tidak dikenal.'));
        }

        return DB::transaction(function () use ($actor, $asset, $status, $reason) {
            $asset = InventoryAsset::whereKey($asset->id)->lockForUpdate()->firstOrFail();

            if (in_array($asset->status, ['loaned', 'retired'], true)) {
                $this->fail(__('Status aset yang sedang dipinjam atau sudah dihapusbukukan tidak dapat diubah.'));
            }

            if ($asset->status === $status) {
                $this->fail(__('Aset sudah berstatus tersebut.'));
            }

            $before = $asset->status;
            $asset->update(['status' => $status]);

            $this->audit->record('inventory.asset.status_changed', 'inventory', [
                'actor' => $actor, 'entity_type' => 'inventory_asset', 'entity_id' => $asset->id,
                'reason' => $reason,
                'before' => ['status' => $before],
                'after' => ['asset_tag' => $asset->asset_tag, 'status' => $status],
            ]);

            return $asset;
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['asset' => [$message]]);
    }
}
