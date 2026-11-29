<?php

namespace App\Modules\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'transaction_code',
    'cash_account_id',
    'category_id',
    'direction',
    'amount',
    'occurred_on',
    'description',
    'counterparty',
    'payment_reference',
    'source_type',
    'source_id',
    'status',
    'idempotency_key',
    'created_by',
    'approved_by',
    'approved_at',
    'review_note',
    'posted_at',
    'reverse_reason',
    'reversed_by',
    'reversed_at',
])]
class CashTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'occurred_on' => 'date',
            'approved_at' => 'datetime',
            'posted_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Menunggu persetujuan'),
            'posted' => __('Tercatat di kas'),
            'rejected' => __('Ditolak'),
            'cancelled' => __('Dibatalkan'),
            'reversed' => __('Di-reversal'),
            default => $this->status,
        };
    }

    public function directionLabel(): string
    {
        return $this->direction === 'in' ? __('Masuk') : __('Keluar');
    }

    public function sourceLabel(): string
    {
        return match ($this->source_type) {
            'maggot_sale' => __('Penjualan maggot'),
            'fish_sale' => __('Penjualan lele'),
            'bank_payout' => __('Pembayaran Bank Sampah'),
            'partner_support' => __('Dukungan mitra'),
            'purchase' => __('Pembelian pengadaan'),
            default => __('Manual'),
        };
    }
}
