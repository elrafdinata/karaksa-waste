<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use App\Modules\Partnership\Models\PartnerSupport;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'receipt_code', 'support_id', 'item_id', 'location_id', 'quantity', 'received_on', 'condition_note',
    'notes', 'status', 'reverse_reason', 'movement_id', 'idempotency_key', 'received_by',
])]
class PartnerGoodsReceipt extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'received_on' => 'date'];
    }

    public function support(): BelongsTo
    {
        return $this->belongsTo(PartnerSupport::class, 'support_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
