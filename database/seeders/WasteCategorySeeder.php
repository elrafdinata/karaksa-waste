<?php

namespace Database\Seeders;

use App\Modules\WasteSorting\Models\WasteCategory;
use Illuminate\Database\Seeder;

class WasteCategorySeeder extends Seeder
{
    /**
     * Jenis sampah awal sesuai Spesifikasi 4.2 dan 4.9. Tanpa tarif (TBD).
     * Aman dijalankan ulang: hanya menambah kode yang belum ada.
     * Satuan semua kg sebagai default; satuan minyak jelantah (kg atau liter) masih TBD.
     */
    public function run(): void
    {
        $rows = [
            ['code' => 'pet', 'name' => 'PET (botol plastik)', 'classification' => 'bernilai'],
            ['code' => 'kardus', 'name' => 'Kardus', 'classification' => 'bernilai'],
            ['code' => 'kertas', 'name' => 'Kertas', 'classification' => 'bernilai'],
            ['code' => 'logam', 'name' => 'Logam', 'classification' => 'bernilai'],
            ['code' => 'minyak_jelantah', 'name' => 'Minyak jelantah', 'classification' => 'bernilai'],
            ['code' => 'organik', 'name' => 'Organik/basah', 'classification' => 'organik'],
            ['code' => 'residu', 'name' => 'Residu', 'classification' => 'residu'],
            ['code' => 'b3_khusus', 'name' => 'B3/limbah khusus', 'classification' => 'b3_khusus'],
        ];

        foreach ($rows as $row) {
            WasteCategory::firstOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name'], 'classification' => $row['classification'], 'unit' => 'kg']
            );
        }
    }
}
