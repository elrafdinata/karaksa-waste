<?php

namespace App\Modules\WasteSorting\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'classification', 'unit', 'is_active'])]
class WasteCategory extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(WasteRate::class, 'waste_category_id');
    }

    public function maggotRules(): HasMany
    {
        return $this->hasMany(\App\Modules\OrganicMaggot\Models\MaggotConversionRule::class, 'waste_category_id');
    }

    /** Label klasifikasi untuk tampilan. */
    public function classificationLabel(): string
    {
        return match ($this->classification) {
            'bernilai' => __('Bernilai'),
            'organik' => __('Organik'),
            'residu' => __('Residu'),
            'b3_khusus' => __('B3/khusus'),
            default => (string) $this->classification,
        };
    }

    /** Tarif yang berlaku pada tanggal tertentu (butuh relasi rates sudah dimuat). */
    public function currentRate(?CarbonInterface $on = null): ?WasteRate
    {
        $on ??= today();

        return $this->rates
            ->first(fn (WasteRate $rate) => $rate->isEffectiveOn($on));
    }

    /** Tarif disetujui terdekat yang baru berlaku di masa depan. */
    public function upcomingRate(?CarbonInterface $on = null): ?WasteRate
    {
        $on ??= today();

        return $this->rates
            ->filter(fn (WasteRate $rate) => $rate->status === 'approved' && $rate->effective_from->gt($on))
            ->sortBy('effective_from')
            ->first();
    }

    public function draftCount(): int
    {
        return $this->rates->where('status', 'draft')->count();
    }
}
