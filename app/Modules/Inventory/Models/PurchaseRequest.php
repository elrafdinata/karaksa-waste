<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Partnership\Models\Partnership;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['request_code', 'module', 'purpose', 'status', 'cancel_reason', 'idempotency_key', 'requested_by'])]
class PurchaseRequest extends Model
{
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class, 'request_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(PurchaseApproval::class, 'request_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class, 'request_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function moduleLabel(): string
    {
        return Partnership::modules()[$this->module] ?? (string) $this->module;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Menunggu persetujuan'),
            'approved' => __('Disetujui'),
            'rejected' => __('Ditolak'),
            'cancelled' => __('Dibatalkan'),
            'purchased' => __('Sudah dibeli'),
            'completed' => __('Selesai diterima'),
            default => (string) $this->status,
        };
    }
}
