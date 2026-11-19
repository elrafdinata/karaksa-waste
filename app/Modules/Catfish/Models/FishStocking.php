<?php

namespace App\Modules\Catfish\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'stocking_code',
    'pond_id',
    'stocked_on',
    'seed_source',
    'initial_count',
    'avg_weight_g',
    'is_estimate',
    'status',
    'idempotency_key',
    'operator_id',
    'reverse_reason',
])]
class FishStocking extends Model
{
    protected function casts(): array
    {
        return [
            'stocked_on' => 'date',
            'avg_weight_g' => 'decimal:2',
            'is_estimate' => 'boolean',
        ];
    }

    public function pond(): BelongsTo
    {
        return $this->belongsTo(FishPond::class, 'pond_id');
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
