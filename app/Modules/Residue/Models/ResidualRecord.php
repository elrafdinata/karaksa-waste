<?php

namespace App\Modules\Residue\Models;

use App\Models\User;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\WasteSorting\Models\WasteCategory;
use App\Modules\WasteSorting\Models\WasteIntakeItem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'record_code',
    'waste_intake_item_id',
    'waste_category_id',
    'weight',
    'accepted_weight',
    'received_at',
    'handling_method',
    'location_id',
    'evidence_note',
    'status',
    'confirmed_by',
    'confirmed_at',
    'cancel_reason',
])]
class ResidualRecord extends Model
{
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:3',
            'accepted_weight' => 'decimal:3',
            'received_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(WasteIntakeItem::class, 'waste_intake_item_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'waste_category_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function disposals(): HasMany
    {
        return $this->hasMany(ResidualDisposal::class, 'record_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Menunggu verifikasi'),
            'stored' => __('Tersimpan'),
            'cancelled' => __('Dibatalkan'),
            default => (string) $this->status,
        };
    }

    /** Contoh: "12,5 kg". */
    public static function formatWeight(float|string|null $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',').' kg';
    }
}
