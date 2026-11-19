<?php

namespace App\Modules\OrganicMaggot\Models;

use App\Models\User;
use App\Modules\Inventory\Models\StockLocation;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'batch_code',
    'source',
    'started_at',
    'location_id',
    'current_status',
    'notes',
    'closed_at',
    'closed_by',
    'created_by',
])]
class MaggotBatch extends Model
{
    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(MaggotHarvest::class, 'batch_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(MaggotBatchMovement::class, 'batch_id');
    }

    public function isActive(): bool
    {
        return $this->current_status === 'active';
    }

    public function statusLabel(): string
    {
        return $this->isActive() ? __('Aktif') : __('Ditutup');
    }
}
