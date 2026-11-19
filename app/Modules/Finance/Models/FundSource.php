<?php

namespace App\Modules\Finance\Models;

use App\Modules\Partnership\Models\PartnerSupport;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'source_code',
    'partner_support_id',
    'name',
    'restricted',
    'restriction_terms',
    'transfer_allowed',
    'agreement_number',
    'received_on',
    'total_amount',
    'status',
    'cancel_reason',
    'created_by',
])]
class FundSource extends Model
{
    protected function casts(): array
    {
        return [
            'restricted' => 'boolean',
            'transfer_allowed' => 'boolean',
            'received_on' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function support(): BelongsTo
    {
        return $this->belongsTo(PartnerSupport::class, 'partner_support_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(FundAllocation::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(FundTransfer::class);
    }

    /** Sisa dana boleh dimutasi: dana bebas, atau dana terikat yang perjanjiannya mengizinkan. */
    public function canTransfer(): bool
    {
        return ! $this->restricted || $this->transfer_allowed;
    }
}
