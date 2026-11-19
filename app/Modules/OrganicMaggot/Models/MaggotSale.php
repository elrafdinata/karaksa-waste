<?php

namespace App\Modules\OrganicMaggot\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sale_code',
    'buyer_name',
    'batch_id',
    'product_id',
    'quantity',
    'price_per_unit',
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
class MaggotSale extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'price_per_unit' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'sold_at' => 'date',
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
