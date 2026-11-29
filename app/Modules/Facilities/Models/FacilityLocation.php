<?php

namespace App\Modules\Facilities\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'type', 'latitude', 'longitude', 'address', 'description', 'is_active', 'created_by'])]
class FacilityLocation extends Model
{
    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float', 'is_active' => 'boolean'];
    }

    /** @return array<string, string> */
    public static function typeLabels(): array
    {
        return [
            'tps' => __('TPS / titik kumpul'),
            'bank_sampah' => __('Bank Sampah'),
            'maggot' => __('Maggot'),
            'lele' => __('Budidaya Lele'),
            'residu' => __('Residu'),
            'kantor' => __('Kantor / posko'),
            'lainnya' => __('Lainnya'),
        ];
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->type] ?? $this->type;
    }

    /** Tautan peta di tab baru. Hanya angka koordinat yang masuk ke alamat. */
    public function mapUrl(): string
    {
        return 'https://www.openstreetmap.org/?mlat='.$this->latitude.'&mlon='.$this->longitude.'#map=17/'.$this->latitude.'/'.$this->longitude;
    }

    /** Alamat peta tertanam (iframe OpenStreetMap), tanpa pustaka JavaScript tambahan. */
    public function embedUrl(): string
    {
        $d = 0.004;
        $bbox = implode(',', [$this->longitude - $d, $this->latitude - $d, $this->longitude + $d, $this->latitude + $d]);

        return 'https://www.openstreetmap.org/export/embed.html?bbox='.$bbox.'&layer=mapnik&marker='.$this->latitude.','.$this->longitude;
    }
}
