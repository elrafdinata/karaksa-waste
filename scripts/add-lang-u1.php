<?php

/**
 * Fase 12 / U1 - menambahkan teks baru ke lang/id.json dan lang/en.json.
 * Aman dijalankan berulang: hanya menambah kunci yang belum ada.
 *
 * Jalankan dari folder proyek:  php scripts\add-lang-u1.php
 */

$new = [
    'id' => ['Tutup' => 'Tutup'],
    'en' => ['Tutup' => 'Close'],
];

foreach ($new as $locale => $pairs) {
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
    foreach ($pairs as $key => $value) {
        if (! array_key_exists($key, $data)) {
            $data[$key] = $value;
            $added++;
        }
    }
    if ($added > 0) {
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
    }
    echo "lang/{$locale}.json: {$added} kunci ditambahkan\n";
}
