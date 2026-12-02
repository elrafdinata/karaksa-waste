<?php

// Mengganti alamat server bawaan APK ke server produksi. Aman dijalankan berulang.
$file = __DIR__.'/../mobile/lib/core/config/app_config.dart';
if (! is_file($file)) {
    fwrite(STDERR, "mobile/lib/core/config/app_config.dart tidak ditemukan.\n");
    exit(1);
}
$src = file_get_contents($file);
$new = 'https://app.karaksa30.my.id';
if (str_contains($src, "defaultServerUrl = '{$new}'")) {
    echo "Sudah memakai {$new}.\n";
    exit(0);
}
$out = preg_replace(
    "/static const defaultServerUrl = '[^']*';/",
    "static const defaultServerUrl = '{$new}';",
    $src,
    1,
    $count
);
if ($count !== 1) {
    fwrite(STDERR, "Baris defaultServerUrl tidak ditemukan.\n");
    exit(1);
}
$out = str_replace(
    "/// Alamat bawaan untuk emulator Android (10.0.2.2 = PC tempat emulator berjalan).\n  /// Di HP asli, ubah lewat layar Pengaturan server.",
    "/// Alamat bawaan: server produksi. Bisa diubah lewat layar Pengaturan server\n  /// (untuk uji lokal: http://10.0.2.2:8000 di emulator).",
    $out
);
file_put_contents($file, $out);
echo "Alamat bawaan APK sekarang {$new}\n";
