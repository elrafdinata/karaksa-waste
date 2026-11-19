<?php

namespace App\Modules\WasteSorting\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'record_code',
    'waste_intake_item_id',
    'waste_category_id',
    'weight',
    'unit',
    'source_name',
    'handling_destination',
    'status',
    'notes',
    'created_by',
])]
class SpecialWasteRecord extends Model
{
    protected function casts(): array
    {
        return ['weight' => 'decimal:3'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(WasteIntakeItem::class, 'waste_intake_item_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'waste_category_id');
    }
}
