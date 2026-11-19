<?php

namespace App\Modules\Catfish\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'harvest_code',
    'pond_id',
    'harvested_on',
    'harvest_count',
    'weight_kg',
    'is_estimate',
    'status',
    'idempotency_key',
    'operator_id',
    'reverse_reason',
])]
class FishHarvest extends Model
{
    protected function casts(): array
    {
        return [
            'harvested_on' => 'date',
            'weight_kg' => 'decimal:3',
            'is_estimate' => 'boolean',
        ];
    }

    public function pond(): BelongsTo
    {
        return $this->belongsTo(FishPond::class, 'pond_id');
    }
    public function sales(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(FishSale::class, 'harvest_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
    public function statusLabel(): string
    {
        return $this->status === 'reversed' ? __('Di-reversal') : __('Tercatat');
    }
}
