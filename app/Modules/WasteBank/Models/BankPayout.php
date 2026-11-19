<?php

namespace App\Modules\WasteBank\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'withdrawal_request_id',
    'customer_id',
    'amount',
    'paid_by',
    'paid_at',
    'payment_reference',
    'customer_bank_ledger_id',
    'cash_transaction_id',
])]
class BankPayout extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function withdrawal(): BelongsTo
    {
        return $this->belongsTo(BankWithdrawal::class, 'withdrawal_request_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
