<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'loan_code', 'asset_id', 'borrower_name', 'checkout_at', 'expected_return_on', 'returned_at',
    'condition_before', 'condition_after', 'status', 'notes', 'return_notes', 'created_by', 'returned_by',
])]
class AssetLoan extends Model
{
    protected function casts(): array
    {
        return ['checkout_at' => 'datetime', 'returned_at' => 'datetime', 'expected_return_on' => 'date'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(InventoryAsset::class, 'asset_id');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'loaned' && $this->expected_return_on->lt(today());
    }
}
