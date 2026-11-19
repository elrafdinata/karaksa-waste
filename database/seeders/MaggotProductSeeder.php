<?php

namespace Database\Seeders;

use App\Modules\OrganicMaggot\Models\MaggotProduct;
use Illuminate\Database\Seeder;

class MaggotProductSeeder extends Seeder
{
    /** Aman dijalankan berulang kali. */
    public function run(): void
    {
        foreach ([
            ['maggot_segar', 'Maggot segar', 'fresh'],
            ['maggot_kering', 'Maggot kering', 'dried'],
            ['maggot_olahan', 'Maggot olahan', 'processed'],
        ] as [$code, $name, $form]) {
            MaggotProduct::firstOrCreate(['code' => $code], ['name' => $name, 'form' => $form, 'unit' => 'kg', 'is_active' => true]);
        }
    }
}
