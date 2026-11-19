<?php

namespace App\Modules\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'transfer_code',
    'fund_source_id',
    'from_allocation_id',
    'to_allocation_id',
    'amount',
    'agreement_number',
    'reason',
    'status',
    'idempotency_key',
    'requested_by',
    'reviewed_by',
    'reviewed_at',
    'review_note',
])]
class FundTransfer extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    public function from(): BelongsTo
    {
        return $this->belongsTo(FundAllocation::class, 'from_allocation_id');
    }

    public function to(): BelongsTo
    {
        return $this->belongsTo(FundAllocation::class, 'to_allocation_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Menunggu persetujuan'),
            'approved' => __('Disetujui'),
            'rejected' => __('Ditolak'),
            'cancelled' => __('Dibatalkan'),
            default => (string) $this->status,
        };
    }
}
