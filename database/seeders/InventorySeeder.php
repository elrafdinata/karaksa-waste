<?php

namespace Database\Seeders;

use App\Modules\Inventory\Models\InventoryCategory;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /** Aman dijalankan berulang kali. Kategori awal dari Spesifikasi 4.9; nama yang sudah diedit tidak ditimpa. */
    public function run(): void
    {
        foreach ([
            'INV' => 'Inventaris umum dan aset pakai ulang',
            'OPS' => 'Persediaan operasional',
            'MAG' => 'Bahan dan pakan maggot',
            'LEL' => 'Pakan dan perlengkapan lele',
            'SAM' => 'Hasil pemilahan',
        ] as $code => $name) {
            InventoryCategory::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}
