<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'count_code', 'location_id', 'status', 'notes', 'idempotency_key', 'created_by',
    'reviewed_by', 'reviewed_at', 'review_note',
])]
class InventoryCount extends Model
{
    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InventoryCountLine::class, 'count_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Menunggu persetujuan'),
            'approved' => __('Disetujui'),
            'rejected' => __('Ditolak'),
            'cancelled' => __('Dibatalkan'),
            default => (string) $this->status,
        };
    }
}
