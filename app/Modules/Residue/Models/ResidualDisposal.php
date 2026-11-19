<?php

namespace App\Modules\Residue\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'disposal_code',
    'record_id',
    'disposal_date',
    'destination',
    'quantity',
    'document_reference',
    'status',
    'idempotency_key',
    'created_by',
    'reverse_reason',
])]
class ResidualDisposal extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'disposal_date' => 'date',
        ];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(ResidualRecord::class, 'record_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return $this->status === 'reversed' ? __('Di-reversal') : __('Tercatat');
    }
}
