<?php

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['request_id', 'item_id', 'quantity', 'estimated_price'])]
class PurchaseRequestItem extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'estimated_price' => 'decimal:2'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }
}
