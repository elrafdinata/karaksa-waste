<?php

namespace App\Modules\WasteBank\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\WasteSorting\Models\WasteIntakeItem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'deposit_code',
    'customer_id',
    'waste_intake_item_id',
    'amount',
    'status',
    'confirmed_by',
    'confirmed_at',
    'cancel_reason',
])]
class BankDeposit extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(WasteIntakeItem::class, 'waste_intake_item_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Menunggu verifikasi'),
            'verified' => __('Terverifikasi'),
            'cancelled' => __('Dibatalkan'),
            'reversed' => __('Di-reversal'),
            default => (string) $this->status,
        };
    }
}
