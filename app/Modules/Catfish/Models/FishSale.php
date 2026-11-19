<?php

namespace App\Modules\Catfish\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sale_code',
    'harvest_id',
    'buyer_name',
    'weight_kg',
    'price_per_kg',
    'total_amount',
    'payment_reference',
    'sold_at',
    'status',
    'idempotency_key',
    'operator_id',
    'notes',
    'reverse_reason',
    'cash_transaction_id',
])]
class FishSale extends Model
{
    protected function casts(): array
    {
        return [
            'weight_kg' => 'decimal:3',
            'price_per_kg' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'sold_at' => 'date',
        ];
    }

    public function harvest(): BelongsTo
    {
        return $this->belongsTo(FishHarvest::class, 'harvest_id');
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
