<?php

namespace Database\Seeders;

use App\Modules\Archive\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class ArchiveSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'LGL' => 'Legalitas dan perizinan',
            'KEU' => 'Keuangan',
            'MTR' => 'Kemitraan dan perjanjian',
            'OPS' => 'Operasional dan SOP',
            'LAP' => 'Laporan',
            'LNN' => 'Lainnya',
        ];

        foreach ($categories as $code => $name) {
            DocumentCategory::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}
