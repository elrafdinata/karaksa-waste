<?php

namespace App\Modules\Catfish\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'mortality_code',
    'pond_id',
    'occurred_on',
    'dead_count',
    'reason',
    'is_estimate',
    'status',
    'idempotency_key',
    'operator_id',
    'reverse_reason',
])]
class FishMortality extends Model
{
    protected function casts(): array
    {
        return [
            'occurred_on' => 'date',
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
