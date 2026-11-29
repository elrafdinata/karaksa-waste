<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'purchase_code', 'request_id', 'vendor', 'purchased_on', 'total_amount', 'status', 'evidence_note',
    'cash_transaction_id', 'cancel_reason', 'idempotency_key', 'created_by',
])]
class Purchase extends Model
{
    protected function casts(): array
    {
        return ['purchased_on' => 'date', 'total_amount' => 'decimal:2'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class, 'request_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PurchaseReceipt::class);
    }
}
