<?php

namespace Database\Seeders;

use App\Modules\IdentityAccess\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Aman dijalankan berulang kali (idempotent): memakai updateOrCreate berdasarkan code.
     * Sejak 1 Des 2026 semua role wajib 2FA (email) dan sesi tidak aktif berakhir dalam 10 menit.
     */
    public function run(): void
    {
        $roles = [
            ['super_admin', 'Super Admin', true, 10],
            ['admin_operasional', 'Admin Operasional', true, 10],
            ['petugas_pemilahan', 'Petugas Pemilahan', true, 10],
            ['petugas_bank_sampah', 'Petugas Bank Sampah', true, 10],
            ['operator_maggot', 'Operator Maggot', true, 10],
            ['operator_lele', 'Operator Lele', true, 10],
            ['petugas_residu', 'Petugas Residu', true, 10],
            ['bendahara', 'Bendahara/Keuangan', true, 10],
            ['petugas_kemitraan', 'Petugas Kemitraan', true, 10],
            ['nasabah', 'Nasabah', true, 10],
        ];

        foreach ($roles as [$code, $name, $requiresTwoFactor, $timeout]) {
            Role::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'requires_two_factor' => $requiresTwoFactor,
                    'session_timeout_minutes' => $timeout,
                ]
            );
        }
    }
}
