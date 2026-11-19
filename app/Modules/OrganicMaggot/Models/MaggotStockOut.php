<?php

namespace App\Modules\OrganicMaggot\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'out_code',
    'kind',
    'batch_id',
    'product_id',
    'quantity',
    'occurred_on',
    'destination',
    'pond_id',
    'reason',
    'status',
    'idempotency_key',
    'operator_id',
    'reverse_reason',
])]
class MaggotStockOut extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'occurred_on' => 'date',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaggotBatch::class, 'batch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(MaggotProduct::class, 'product_id');
    }

    public function pond(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Catfish\Models\FishPond::class, 'pond_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            'feed_usage' => __('Pakan lele'),
            'loss' => __('Susut'),
            'damaged' => __('Rusak'),
            'expired' => __('Kedaluwarsa'),
            default => (string) $this->kind,
        };
    }

    public function statusLabel(): string
    {
        return $this->status === 'reversed' ? __('Di-reversal') : __('Tercatat');
    }
}
