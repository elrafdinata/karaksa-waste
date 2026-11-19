<?php

namespace App\Modules\WasteBank\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id',
    'entry_type',
    'direction',
    'amount',
    'balance_after',
    'reference_type',
    'reference_id',
    'reason',
    'actor_id',
    'occurred_at',
])]
class BankLedgerEntry extends Model
{
    protected $table = 'customer_bank_ledger';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'occurred_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function typeLabel(): string
    {
        return match ($this->entry_type) {
            'credit' => __('Kredit'),
            'debit' => __('Debit'),
            'reversal' => __('Reversal'),
            'adjustment' => __('Penyesuaian'),
            default => (string) $this->entry_type,
        };
    }
}
