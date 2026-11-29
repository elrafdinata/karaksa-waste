<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['asset_tag', 'item_id', 'condition', 'status', 'notes', 'created_by'])]
class InventoryAsset extends Model
{
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(AssetLoan::class, 'asset_id');
    }

    public static function conditionLabels(): array
    {
        return ['good' => __('Baik'), 'fair' => __('Cukup'), 'damaged' => __('Rusak')];
    }

    public static function statusLabels(): array
    {
        return ['available' => __('Tersedia'), 'loaned' => __('Dipinjam'), 'repair' => __('Dalam perbaikan'), 'retired' => __('Dihapusbukukan')];
    }

    public function conditionLabel(): string
    {
        return self::conditionLabels()[$this->condition] ?? (string) $this->condition;
    }

    public function statusLabel(): string
    {
        return self::statusLabels()[$this->status] ?? (string) $this->status;
    }
}
