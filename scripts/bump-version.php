<?php

// Menaikkan versi APK ke 1.1.0+2 supaya terpasang sebagai pembaruan di atas versi lama. Aman diulang.
$file = __DIR__.'/../mobile/pubspec.yaml';
if (! is_file($file)) {
    fwrite(STDERR, "mobile/pubspec.yaml tidak ditemukan.\n");
    exit(1);
}
$src = file_get_contents($file);
if (preg_match('/^version:\s*1\.1\.0\+\d+\s*$/m', $src)) {
    echo "Versi sudah 1.1.0.\n";
    exit(0);
}
$out = preg_replace('/^version:\s*\S+\s*$/m', 'version: 1.1.0+2', $src, 1, $count);
if ($count !== 1) {
    fwrite(STDERR, "Baris version tidak ditemukan.\n");
    exit(1);
}
file_put_contents($file, $out);
echo "Versi APK sekarang 1.1.0+2\n";
