<?php

namespace App\Modules\OrganicMaggot\Models;

use App\Models\User;
use App\Modules\WasteSorting\Models\WasteCategory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'waste_category_id',
    'credit_per_unit',
    'effective_from',
    'effective_to',
    'status',
    'created_by',
    'approved_by',
    'approved_at',
])]
class MaggotConversionRule extends Model
{
    protected function casts(): array
    {
        return [
            'credit_per_unit' => 'decimal:3',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'waste_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Contoh: "250 kredit/kg". */
    public function formattedRate(): string
    {
        return MaggotLedgerEntry::trim($this->credit_per_unit).' kredit/kg';
    }

    public function isEffectiveOn(CarbonInterface $date): bool
    {
        return $this->status === 'approved'
            && $this->effective_from->lte($date)
            && ($this->effective_to === null || $this->effective_to->gte($date));
    }

    /** draft | retired | scheduled | active | ended */
    public function stateKey(?CarbonInterface $on = null): string
    {
        $on ??= today();

        if ($this->status !== 'approved') {
            return $this->status;
        }

        if ($this->effective_from->gt($on)) {
            return 'scheduled';
        }

        if ($this->effective_to !== null && $this->effective_to->lt($on)) {
            return 'ended';
        }

        return 'active';
    }

    public function stateLabel(): string
    {
        return match ($this->stateKey()) {
            'draft' => __('Draft'),
            'retired' => __('Dibatalkan'),
            'scheduled' => __('Terjadwal'),
            'ended' => __('Berakhir'),
            default => __('Berlaku'),
        };
    }
}
