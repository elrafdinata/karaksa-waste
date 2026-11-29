<?php

/**
 * Fase 12 / U2 - menambahkan teks baru ke lang/id.json dan lang/en.json.
 * Aman dijalankan berulang: hanya menambah kunci yang belum ada.
 *
 * Jalankan dari folder proyek:  php scripts\add-lang-u2.php
 */

$new = [
    'id' => [
        'Menu utama' => 'Menu utama',
        'Operasional' => 'Operasional',
        'Keuangan dan aset' => 'Keuangan dan aset',
        'Layanan' => 'Layanan',
        'Sistem' => 'Sistem',
        'Bank Sampah Digital' => 'Bank Sampah Digital',
        'Bank sampah digital untuk lingkungan yang lebih bersih' => 'Bank sampah digital untuk lingkungan yang lebih bersih',
        'Selamat pagi' => 'Selamat pagi',
        'Selamat siang' => 'Selamat siang',
        'Selamat sore' => 'Selamat sore',
        'Selamat malam' => 'Selamat malam',
        ':count pekerjaan menunggu tindakanmu.' => ':count pekerjaan menunggu tindakanmu.',
        'Lihat pekerjaan' => 'Lihat pekerjaan',
        'Tidak ada pekerjaan yang menunggu. Terima kasih sudah menjaga lingkungan.' => 'Tidak ada pekerjaan yang menunggu. Terima kasih sudah menjaga lingkungan.',
    ],
    'en' => [
        'Menu utama' => 'Main menu',
        'Operasional' => 'Operations',
        'Keuangan dan aset' => 'Finance and assets',
        'Layanan' => 'Services',
        'Sistem' => 'System',
        'Bank Sampah Digital' => 'Digital Waste Bank',
        'Bank sampah digital untuk lingkungan yang lebih bersih' => 'A digital waste bank for a cleaner environment',
        'Selamat pagi' => 'Good morning',
        'Selamat siang' => 'Good afternoon',
        'Selamat sore' => 'Good afternoon',
        'Selamat malam' => 'Good evening',
        ':count pekerjaan menunggu tindakanmu.' => ':count tasks are waiting for you.',
        'Lihat pekerjaan' => 'View tasks',
        'Tidak ada pekerjaan yang menunggu. Terima kasih sudah menjaga lingkungan.' => 'Nothing is waiting. Thank you for keeping the environment clean.',
    ],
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
