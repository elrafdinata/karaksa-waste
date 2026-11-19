<?php

namespace App\Modules\Catfish\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pond_id',
    'movement_type',
    'direction',
    'count',
    'balance_after',
    'is_estimate',
    'reference_type',
    'reference_id',
    'reason',
    'actor_id',
    'occurred_at',
])]
class FishPopulationMovement extends Model
{
    protected function casts(): array
    {
        return [
            'is_estimate' => 'boolean',
            'occurred_at' => 'datetime',
        ];
    }

    public function pond(): BelongsTo
    {
        return $this->belongsTo(FishPond::class, 'pond_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function typeLabel(): string
    {
        return match ($this->movement_type) {
            'stocking' => __('Tebar'),
            'mortality' => __('Kematian'),
            'harvest' => __('Panen'),
            'adjustment' => __('Penyesuaian'),
            'reversal' => __('Reversal'),
            default => (string) $this->movement_type,
        };
    }
}
