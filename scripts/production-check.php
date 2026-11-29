<?php

/**
 * Pemeriksa kesiapan produksi. Hanya MEMBACA; tidak mengubah apa pun dan tidak mencetak
 * nilai rahasia (kata sandi, kunci). Jalankan: php scripts/production-check.php
 * Opsi: --env=path\ke\.env.produksi  (untuk memeriksa berkas .env server sebelum dipakai)
 */

$root = dirname(__DIR__);
$envPath = $root.DIRECTORY_SEPARATOR.'.env';
foreach ($argv as $a) {
    if (str_starts_with($a, '--env=')) {
        $envPath = substr($a, 6);
    }
}

if (! is_file($envPath)) {
    fwrite(STDERR, "Berkas env tidak ditemukan: {$envPath}\n");
    exit(2);
}

$env = [];
foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || ! str_contains($line, '=')) {
        continue;
    }
    [$k, $v] = explode('=', $line, 2);
    $env[trim($k)] = trim(trim($v), "\"'");
}

$rows = [];
$add = function (string $status, string $what, string $hint = '') use (&$rows) {
    $rows[] = [$status, $what, $hint];
};
$get = fn (string $k, string $d = '') => $env[$k] ?? $d;
$truthy = fn (string $v) => in_array(strtolower($v), ['true', '1', 'yes', 'on'], true);

// --- Aplikasi
$get('APP_ENV') === 'production'
    ? $add('OK', 'APP_ENV=production')
    : $add('GAGAL', 'APP_ENV bukan production', 'Ubah menjadi production di server.');

$truthy($get('APP_DEBUG', 'false'))
    ? $add('GAGAL', 'APP_DEBUG=true', 'Wajib false di produksi: rincian galat tidak boleh tampil ke pengguna.')
    : $add('OK', 'APP_DEBUG=false');

strlen($get('APP_KEY')) >= 20
    ? $add('OK', 'APP_KEY terisi')
    : $add('GAGAL', 'APP_KEY kosong', 'Jalankan php artisan key:generate di server (sekali).');

str_starts_with($get('APP_URL'), 'https://')
    ? $add('OK', 'APP_URL memakai https')
    : $add('GAGAL', 'APP_URL belum https', 'Isi alamat domain asli dengan https://.');

in_array(strtolower($get('LOG_LEVEL', 'debug')), ['debug'], true)
    ? $add('PERINGATAN', 'LOG_LEVEL=debug', 'Pakai warning atau error di produksi agar log tidak membengkak.')
    : $add('OK', 'LOG_LEVEL bukan debug');

// --- Sesi dan cookie
$truthy($get('SESSION_SECURE_COOKIE', 'false'))
    ? $add('OK', 'SESSION_SECURE_COOKIE=true')
    : $add('GAGAL', 'SESSION_SECURE_COOKIE belum true', 'Set true setelah HTTPS aktif agar cookie sesi tidak bocor lewat HTTP.');

$truthy($get('SESSION_ENCRYPT', 'false'))
    ? $add('OK', 'SESSION_ENCRYPT=true')
    : $add('PERINGATAN', 'SESSION_ENCRYPT=false', 'Disarankan true.');

// --- Email (kode 2FA dan reset password dikirim lewat email)
$mailer = strtolower($get('MAIL_MAILER', 'log'));
in_array($mailer, ['log', 'array'], true)
    ? $add('GAGAL', "MAIL_MAILER={$mailer}", 'Kode 2FA hanya ditulis ke log. Isi SMTP sungguhan (smtp, ses, dll.).')
    : $add('OK', "MAIL_MAILER={$mailer}");

if (! in_array($mailer, ['log', 'array'], true)) {
    $get('MAIL_HOST') !== '' ? $add('OK', 'MAIL_HOST terisi') : $add('GAGAL', 'MAIL_HOST kosong');
    str_contains((string) $get('MAIL_FROM_ADDRESS'), 'example.com')
        ? $add('GAGAL', 'MAIL_FROM_ADDRESS masih example.com', 'Pakai alamat pengirim domain sendiri.')
        : $add('OK', 'MAIL_FROM_ADDRESS bukan example.com');
}

// --- Database
$get('DB_CONNECTION') === 'mysql' ? $add('OK', 'DB_CONNECTION=mysql') : $add('PERINGATAN', 'DB_CONNECTION bukan mysql');
$get('DB_USERNAME') === 'root'
    ? $add('GAGAL', 'DB_USERNAME=root', 'Buat pengguna MySQL khusus aplikasi dengan hak seperlunya.')
    : $add('OK', 'DB_USERNAME bukan root');
$get('DB_PASSWORD') === ''
    ? $add('GAGAL', 'DB_PASSWORD kosong', 'Wajib kata sandi kuat di produksi.')
    : $add('OK', 'DB_PASSWORD terisi');
str_ends_with($get('DB_DATABASE'), '_test')
    ? $add('GAGAL', 'DB_DATABASE berakhiran _test', 'Itu database tes, bukan produksi.')
    : $add('OK', 'DB_DATABASE bukan database tes');

// --- Cache/antrean
$get('CACHE_STORE', 'database') === 'array'
    ? $add('GAGAL', 'CACHE_STORE=array', 'Pembatas login tidak bertahan antar permintaan.')
    : $add('OK', 'CACHE_STORE='.$get('CACHE_STORE', 'database'));

// --- Berkas proyek
$gi = is_file($root.'/.gitignore') ? file_get_contents($root.'/.gitignore') : '';
$has = fn (string $text, string $p) => (bool) preg_match('#(^|\n)/?'.preg_quote($p, '#').'(/|\n|$)#', $text);
$mobileGi = is_file($root.'/mobile/.gitignore') ? file_get_contents($root.'/mobile/.gitignore') : '';
$checks = [
    '.env' => $has($gi, '.env'),
    'storage/backups' => $has($gi, 'storage/backups') || is_file($root.'/storage/backups/.gitignore'),
    'mobile/build' => $has($gi, 'mobile/build') || $has($mobileGi, 'build'),
];
foreach ($checks as $p => $ok) {
    $ok ? $add('OK', ".gitignore melindungi {$p}")
        : $add('PERINGATAN', ".gitignore belum melindungi {$p}", 'Jangan sampai ikut ter-commit.');
}

$manifest = $root.'/mobile/android/app/src/main/AndroidManifest.xml';
if (is_file($manifest) && str_contains(file_get_contents($manifest), 'usesCleartextTraffic="true"')) {
    $add('GAGAL', 'Android: usesCleartextTraffic=true', 'Hapus setelah server memakai HTTPS (khusus pengembangan).');
}

foreach (['build.gradle.kts', 'build.gradle'] as $g) {
    $f = $root.'/mobile/android/app/'.$g;
    if (is_file($f) && str_contains(file_get_contents($f), 'signingConfigs.getByName("debug")')) {
        $add('GAGAL', 'Android: APK rilis masih ditandatangani kunci debug', 'Buat kunci rilis (keystore) lalu simpan aman di luar repository.');
        break;
    }
}

// --- Cetak
$count = ['OK' => 0, 'PERINGATAN' => 0, 'GAGAL' => 0];
echo "Pemeriksaan kesiapan produksi ({$envPath})\n".str_repeat('-', 60)."\n";
foreach ($rows as [$s, $w, $h]) {
    $count[$s]++;
    echo str_pad("[{$s}]", 13).$w."\n";
    if ($h !== '' && $s !== 'OK') {
        echo str_repeat(' ', 13).'-> '.$h."\n";
    }
}
echo str_repeat('-', 60)."\nOK: {$count['OK']}  Peringatan: {$count['PERINGATAN']}  Gagal: {$count['GAGAL']}\n";
exit($count['GAGAL'] > 0 ? 1 : 0);
