<?php

namespace App\Modules\Inventory\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'movement_code', 'item_id', 'movement_type', 'quantity', 'source_location_id', 'destination_location_id',
    'source_after', 'destination_after', 'reason', 'reference_type', 'reference_id', 'reversal_of',
    'idempotency_key', 'actor_id', 'occurred_at',
])]
class InventoryMovement extends Model
{
    /** Jenis yang mengurangi lokasi asal, menambah lokasi tujuan, atau keduanya. */
    public const TYPES = ['in', 'out', 'transfer', 'damaged', 'lost', 'adjust_in', 'adjust_out', 'reversal'];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'source_after' => 'decimal:3',
            'destination_after' => 'decimal:3',
            'occurred_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'source_location_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'destination_location_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function typeLabels(): array
    {
        return [
            'in' => __('Masuk'),
            'out' => __('Keluar'),
            'transfer' => __('Pindah lokasi'),
            'damaged' => __('Rusak'),
            'lost' => __('Hilang'),
            'adjust_in' => __('Koreksi tambah'),
            'adjust_out' => __('Koreksi kurang'),
            'reversal' => __('Reversal'),
        ];
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->movement_type] ?? (string) $this->movement_type;
    }
}
