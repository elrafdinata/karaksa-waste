<?php

/**
 * Fase 12 / U4 - teks dialog konfirmasi. Aman dijalankan berulang.
 * Jalankan dari folder proyek:  php scripts\add-lang-u4.php
 */

$pairs = [
    ['Konfirmasi', 'Confirm'],
    ['Batal', 'Cancel'],
    ['Ya, lanjutkan', 'Yes, continue'],
];

foreach (['id' => 0, 'en' => 1] as $locale => $idx) {
    $path = __DIR__.'/../lang/'.$locale.'.json';
    if (! is_file($path)) {
        fwrite(STDERR, "Tidak ditemukan: lang/{$locale}.json\n");
        exit(1);
    }
    $data = json_decode((string) file_get_contents($path), true);
    if (! is_array($data)) {
        fwrite(STDERR, "lang/{$locale}.json bukan JSON yang valid, tidak diubah.\n");
        exit(1);
    }
    $added = 0;
    foreach ($pairs as $pair) {
        if (! array_key_exists($pair[0], $data)) {
            $data[$pair[0]] = $pair[$idx];
            $added++;
        }
    }
    if ($added > 0) {
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    }
    echo "lang/{$locale}.json: {$added} kunci ditambahkan\n";
}
