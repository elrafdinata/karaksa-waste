<?php

return [
    // Disk penyimpanan arsip (lihat config/filesystems.php). Ganti lewat .env bila pindah ke cloud.
    'disk' => env('ARCHIVE_DISK', 'archive'),

    // Ukuran maksimum satu file, dalam kilobyte (10240 = 10 MB).
    'max_kb' => 10240,

    // Jenis file yang diterima.
    'extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'jpg', 'jpeg', 'png', 'webp'],

    // Hasil deteksi isi file yang selalu ditolak (kode, halaman web, program).
    'blocked_mimes' => [
        'text/html', 'application/xhtml+xml', 'image/svg+xml', 'text/x-php', 'application/x-httpd-php',
        'application/x-dosexec', 'application/x-msdownload', 'application/x-executable', 'application/x-sh',
        'text/javascript', 'application/javascript',
    ],

    // Hanya jenis ini yang boleh dibuka langsung di browser (pratinjau). Lainnya selalu diunduh.
    'inline_mimes' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
];
