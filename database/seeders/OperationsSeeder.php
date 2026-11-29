<?php

namespace Database\Seeders;

use App\Modules\Operations\Models\AnnouncementCategory;
use Illuminate\Database\Seeder;

class OperationsSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'UMM' => 'Umum',
            'JDW' => 'Jadwal dan layanan',
            'INF' => 'Informasi program',
            'PEN' => 'Penting',
        ];

        foreach ($categories as $code => $name) {
            AnnouncementCategory::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}
