<?php

namespace App\Modules\Catfish\Models;

use App\Models\User;
use App\Modules\Inventory\Models\StockLocation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'pond_code',
    'name',
    'capacity_count',
    'location_id',
    'status',
    'notes',
    'created_by',
])]
class FishPond extends Model
{
    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(FishPopulationMovement::class, 'pond_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function statusLabel(): string
    {
        return $this->isActive() ? __('Aktif') : __('Nonaktif');
    }
}
