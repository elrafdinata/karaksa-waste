<?php

/**
 * Menonaktifkan semua akun uji UAT (username berawalan uat_). Akun tidak dihapus karena
 * riwayat audit terhubung ke akun. Jalankan:  php artisan tinker scripts/uat-users-deactivate.php
 */
$count = \App\Models\User::where('username', 'like', 'uat\\_%')->update(['status' => 'inactive']);

echo "{$count} akun UAT dinonaktifkan.\n";
