<?php

namespace Database\Seeders;

use App\Modules\Customer\Models\CustomerCategory;
use Illuminate\Database\Seeder;

class CustomerCategorySeeder extends Seeder
{
    /** Aman dijalankan ulang: hanya menambah kode yang belum ada, tidak menimpa. */
    public function run(): void
    {
        $rows = [
            ['code' => 'rumah_tangga', 'name' => 'Rumah Tangga'],
            ['code' => 'umkm', 'name' => 'UMKM'],
            ['code' => 'mitra_lembaga', 'name' => 'Mitra/Lembaga'],
        ];

        foreach ($rows as $row) {
            CustomerCategory::firstOrCreate(['code' => $row['code']], ['name' => $row['name']]);
        }
    }
}
