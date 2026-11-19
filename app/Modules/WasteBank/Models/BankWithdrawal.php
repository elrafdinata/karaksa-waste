<?php

namespace App\Modules\WasteBank\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'request_code',
    'customer_id',
    'amount',
    'status',
    'idempotency_key',
    'requested_by',
    'requested_at',
    'reviewed_by',
    'reviewed_at',
    'review_note',
    'paid_at',
    'payment_reference',
])]
class BankWithdrawal extends Model
{
    protected $table = 'bank_withdrawal_requests';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function payout(): HasOne
    {
        return $this->hasOne(BankPayout::class, 'withdrawal_request_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Menunggu persetujuan'),
            'approved' => __('Disetujui'),
            'rejected' => __('Ditolak'),
            'paid' => __('Dibayar'),
            'cancelled' => __('Dibatalkan'),
            default => (string) $this->status,
        };
    }
}
