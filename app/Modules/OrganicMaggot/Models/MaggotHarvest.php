<?php

namespace App\Modules\OrganicMaggot\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'batch_id',
    'product_id',
    'quantity',
    'harvested_at',
    'operator_id',
    'status',
    'reverse_reason',
])]
class MaggotHarvest extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'harvested_at' => 'date',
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

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function statusLabel(): string
    {
        return $this->status === 'reversed' ? __('Di-reversal') : __('Tercatat');
    }
}
