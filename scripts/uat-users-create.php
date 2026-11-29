<?php

/**
 * Membuat akun uji UAT (satu per role, awalan uat_) di database LOKAL pengembangan.
 * Jalankan:  php artisan tinker scripts/uat-users-create.php
 * Aman dijalankan berulang. Kata sandi uji: Uji-Coba-2026!   (hanya untuk UAT, jangan dipakai di produksi)
 * Kode 2FA (Super Admin, Admin Operasional, Bendahara) ada di storage\logs\laravel.log karena MAIL_MAILER=log.
 */
$password = 'Uji-Coba-2026!';
$codes = [
    'admin_operasional', 'petugas_pemilahan', 'petugas_bank_sampah', 'operator_maggot',
    'operator_lele', 'petugas_residu', 'bendahara', 'bendahara_2', 'petugas_kemitraan',
];

foreach ($codes as $code) {
    // bendahara_2 = bendahara kedua, dibutuhkan untuk uji "pembuat tidak boleh menyetujui sendiri".
    $roleCode = $code === 'bendahara_2' ? 'bendahara' : $code;
    $role = \App\Modules\IdentityAccess\Models\Role::where('code', $roleCode)->first();

    if (! $role) {
        echo "Role {$roleCode} tidak ditemukan, dilewati.\n";
        continue;
    }

    $username = 'uat_'.$code;
    $user = \App\Models\User::where('username', $username)->first();

    if (! $user) {
        $user = \App\Models\User::create([
            'name' => 'UAT '.$role->name.($code === 'bendahara_2' ? ' 2' : ''),
            'username' => $username,
            'email' => 'uat.'.$code.'@example.test',
            'password' => $password,
        ]);
    }

    $user->forceFill(['status' => 'active', 'primary_role_id' => $role->id, 'must_change_password' => false])->save();
    $user->roles()->syncWithoutDetaching([$role->id]);

    echo "OK  {$username}  ({$role->name})\n";
}

echo "\nKata sandi semua akun UAT: {$password}\n";
