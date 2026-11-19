<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['usage_code', 'allocation_id', 'cash_transaction_id', 'amount', 'purpose', 'status', 'reverse_reason', 'idempotency_key', 'created_by'])]
class FundUsage extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(FundAllocation::class, 'allocation_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(CashTransaction::class, 'cash_transaction_id');
    }
}
