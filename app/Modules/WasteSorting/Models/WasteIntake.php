<?php

namespace App\Modules\WasteSorting\Models;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'intake_code',
    'customer_id',
    'source_type',
    'source_name',
    'received_at',
    'operator_id',
    'status',
    'confirmed_by',
    'confirmed_at',
    'cancelled_by',
    'cancelled_at',
    'cancel_reason',
    'notes',
])]
class WasteIntake extends Model
{
    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WasteIntakeItem::class, 'waste_intake_id');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /** Nama sumber untuk tampilan: nama nasabah, atau nama sumber yang diketik. */
    public function sourceDisplayName(): string
    {
        if ($this->source_type === 'customer') {
            return $this->customer
                ? $this->customer->member_code.' — '.$this->customer->name
                : '—';
        }

        return $this->source_name ?: '—';
    }

    public function sourceTypeLabel(): string
    {
        return match ($this->source_type) {
            'customer' => __('Nasabah'),
            'general' => __('Umum'),
            'partner' => __('Mitra/Lembaga'),
            default => (string) $this->source_type,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => __('Draft'),
            'confirmed' => __('Terkonfirmasi'),
            'cancelled' => __('Dibatalkan'),
            default => (string) $this->status,
        };
    }
}
