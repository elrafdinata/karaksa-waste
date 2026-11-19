<?php

namespace Database\Seeders;

use App\Modules\IdentityAccess\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Aman dijalankan berulang kali (idempotent): memakai updateOrCreate berdasarkan code.
     * 2FA wajib dan timeout sesi mengikuti Master Specification bagian 3.5 dan 3.6.
     */
    public function run(): void
    {
        $roles = [
            ['super_admin', 'Super Admin', true, 15],
            ['admin_operasional', 'Admin Operasional', true, 15],
            ['petugas_pemilahan', 'Petugas Pemilahan', false, 30],
            ['petugas_bank_sampah', 'Petugas Bank Sampah', false, 30],
            ['operator_maggot', 'Operator Maggot', false, 30],
            ['operator_lele', 'Operator Lele', false, 30],
            ['petugas_residu', 'Petugas Residu', false, 30],
            ['bendahara', 'Bendahara/Keuangan', true, 15],
            ['petugas_kemitraan', 'Petugas Kemitraan', false, 30],
            ['nasabah', 'Nasabah', false, 30],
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
