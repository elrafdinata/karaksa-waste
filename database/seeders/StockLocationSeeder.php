<?php

namespace Database\Seeders;

use App\Modules\Inventory\Models\StockLocation;
use Illuminate\Database\Seeder;

class StockLocationSeeder extends Seeder
{
    /**
     * Aman dijalankan berulang kali. Lokasi awal dari contoh di Spesifikasi 4.9;
     * Admin dapat menambah lokasi lain.
     */
    public function run(): void
    {
        foreach ([
            'area_budidaya_maggot' => 'Area Budidaya Maggot',
            'gudang_utama' => 'Gudang Utama',
            'area_bank_sampah' => 'Area Bank Sampah',
            'area_kolam_lele' => 'Area Kolam Lele',
            'area_residu' => 'Area Residu',
        ] as $code => $name) {
            StockLocation::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}
