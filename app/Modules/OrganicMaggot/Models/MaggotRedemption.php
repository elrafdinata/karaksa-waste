<?php

namespace App\Modules\OrganicMaggot\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'redemption_code',
    'customer_id',
    'batch_id',
    'product_id',
    'grams',
    'credit_used',
    'status',
    'idempotency_key',
    'operator_id',
    'redeemed_at',
    'reverse_reason',
])]
class MaggotRedemption extends Model
{
    protected function casts(): array
    {
        return [
            'credit_used' => 'decimal:3',
            'redeemed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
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
