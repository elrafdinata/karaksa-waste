<?php

namespace App\Modules\WasteSorting\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'waste_intake_id',
    'waste_category_id',
    'weight',
    'unit',
    'waste_rate_id',
    'rate_snapshot',
    'calculated_value',
    'destination_module',
    'status',
    'notes',
])]
class WasteIntakeItem extends Model
{
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:3',
            'rate_snapshot' => 'decimal:2',
            'calculated_value' => 'decimal:2',
        ];
    }

    public function intake(): BelongsTo
    {
        return $this->belongsTo(WasteIntake::class, 'waste_intake_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WasteCategory::class, 'waste_category_id');
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(WasteRate::class, 'waste_rate_id');
    }

    public function residualRecord(): HasOne
    {
        return $this->hasOne(\App\Modules\Residue\Models\ResidualRecord::class, 'waste_intake_item_id');
    }

    public function organicIntake(): HasOne
    {
        return $this->hasOne(\App\Modules\OrganicMaggot\Models\OrganicIntake::class, 'waste_intake_item_id');
    }

    public function deposit(): HasOne
    {
        return $this->hasOne(\App\Modules\WasteBank\Models\BankDeposit::class, 'waste_intake_item_id');
    }

    public function specialRecord(): HasOne
    {
        return $this->hasOne(SpecialWasteRecord::class, 'waste_intake_item_id');
    }

    /** Contoh: "Rp 1.500" atau "Rp 1.500,50". */
    public static function money(float|string $value): string
    {
        $value = (float) $value;

        return 'Rp '.($value == floor($value)
            ? number_format($value, 0, ',', '.')
            : number_format($value, 2, ',', '.'));
    }

    /** Contoh: "2,5 kg" atau "1.250 kg". */
    public function formattedWeight(): string
    {
        $text = rtrim(rtrim(number_format((float) $this->weight, 3, ',', '.'), '0'), ',');

        return $text.' '.$this->unit;
    }

    /** Tujuan default menurut klasifikasi kategori. */
    public static function destinationFor(string $classification): string
    {
        return match ($classification) {
            'bernilai' => 'bank_sampah',
            'organik' => 'organik',
            'residu' => 'residu',
            default => 'b3_khusus',
        };
    }

    public function destinationLabel(): string
    {
        return match ($this->destination_module) {
            'bank_sampah' => __('Bank Sampah'),
            'organik' => __('Organik'),
            'residu' => __('Residu'),
            'b3_khusus' => __('B3/khusus'),
            default => (string) $this->destination_module,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Menunggu'),
            'routed' => __('Diarahkan'),
            'cancelled' => __('Dibatalkan'),
            default => (string) $this->status,
        };
    }
}
