<?php

namespace App\Modules\OrganicMaggot\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'batch_id',
    'product_id',
    'movement_type',
    'direction',
    'quantity',
    'balance_after',
    'unit',
    'counterparty',
    'reference_type',
    'reference_id',
    'reason',
    'actor_id',
    'occurred_at',
])]
class MaggotBatchMovement extends Model
{
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'balance_after' => 'decimal:3',
            'occurred_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MaggotBatch::class, 'batch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(MaggotProduct::class, 'product_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function typeLabel(): string
    {
        return match ($this->movement_type) {
            'harvest' => __('Panen'),
            'redemption' => __('Penebusan'),
            'feed_usage' => __('Pakan lele'),
            'sale' => __('Penjualan'),
            'loss' => __('Susut'),
            'damaged' => __('Rusak'),
            'expired' => __('Kedaluwarsa'),
            'reversal' => __('Reversal'),
            'adjustment' => __('Penyesuaian'),
            default => (string) $this->movement_type,
        };
    }

    /** Contoh: "12,5 kg". */
    public static function formatQuantity(float|string|null $value, string $unit = 'kg'): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',').' '.$unit;
    }
}
