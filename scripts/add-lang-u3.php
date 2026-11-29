<?php

/**
 * Fase 12 / U3 - menambahkan teks baru ke lang/id.json dan lang/en.json.
 * Aman dijalankan berulang: hanya menambah kunci yang belum ada.
 *
 * Jalankan dari folder proyek:  php scripts\add-lang-u3.php
 */

$pairs = [
    // [Indonesia, English]
    ['Pilah sampah, tumbuhkan manfaat', 'Sort waste, grow value'],
    ['Satu sistem untuk Bank Sampah, Maggot, dan Lele Kelurahan Kadu Agung.', 'One system for the Waste Bank, Maggot, and Catfish programs of Kadu Agung.'],
    ['Tabungan sampah nasabah yang tercatat rapi dan transparan.', 'Members\' waste savings, recorded neatly and transparently.'],
    ['Sampah organik diolah menjadi maggot yang bernilai.', 'Organic waste turned into valuable maggots.'],
    ['Budidaya lele dari pakan hasil olahan sendiri.', 'Catfish farming with feed made in-house.'],
    ['Kelurahan Kadu Agung', 'Kadu Agung Village'],
    ['Selamat datang', 'Welcome'],
    ['Masuk untuk mengelola operasional Bank Sampah, Maggot, dan Lele Kelurahan Kadu Agung.', 'Sign in to manage the Waste Bank, Maggot, and Catfish operations of Kadu Agung.'],
    ['Masuk', 'Sign in'],
    ['Username atau email', 'Username or email'],
    ['Password', 'Password'],
    ['Lupa password?', 'Forgot password?'],
    ['Tampilkan password', 'Show password'],
    ['Sembunyikan password', 'Hide password'],
    ['Caps Lock sedang aktif.', 'Caps Lock is on.'],
    ['Verifikasi', 'Verify'],
    ['Verifikasi dua langkah', 'Two-step verification'],
    ['Kami mengirim kode 6 angka ke :email. Kode berlaku 10 menit.', 'We sent a 6-digit code to :email. The code is valid for 10 minutes.'],
    ['Kode verifikasi', 'Verification code'],
    ['Kirim ulang kode', 'Resend code'],
    ['Batal dan keluar', 'Cancel and sign out'],
    ['Lupa password', 'Forgot password'],
    ['Masukkan email akunmu. Kami kirim tautan untuk membuat password baru.', 'Enter your account email. We will send a link to create a new password.'],
    ['Email', 'Email'],
    ['Kirim tautan reset', 'Send reset link'],
    ['Kembali ke halaman masuk', 'Back to sign in'],
    ['Password baru', 'New password'],
    ['Buat password baru', 'Create a new password'],
    ['Minimal 10 karakter, mengandung huruf dan angka.', 'At least 10 characters, with letters and numbers.'],
    ['Ulangi password baru', 'Repeat new password'],
    ['Simpan password', 'Save password'],
    ['Ganti bahasa', 'Change language'],
    ['Ganti tema terang atau gelap', 'Switch light or dark theme'],
    ['Akses ditolak', 'Access denied'],
    ['Kamu tidak memiliki izin untuk membuka halaman ini.', 'You do not have permission to open this page.'],
    ['Halaman tidak ditemukan', 'Page not found'],
    ['Alamat yang kamu buka tidak ada atau sudah dipindahkan.', 'The address you opened does not exist or has been moved.'],
    ['Sesi halaman berakhir', 'Page session expired'],
    ['Halaman terlalu lama terbuka. Muat ulang halaman lalu coba lagi.', 'The page was open too long. Reload it and try again.'],
    ['Terlalu banyak permintaan', 'Too many requests'],
    ['Tunggu sebentar, lalu coba lagi.', 'Wait a moment, then try again.'],
    ['Terjadi kesalahan', 'Something went wrong'],
    ['Maaf, ada masalah di sisi sistem. Kesalahan ini sudah dicatat. Coba lagi nanti.', 'Sorry, there is a problem on our side. It has been logged. Please try again later.'],
    ['Sedang pemeliharaan', 'Under maintenance'],
    ['Sistem sedang dalam pemeliharaan. Silakan kembali beberapa saat lagi.', 'The system is under maintenance. Please come back shortly.'],
    ['Kembali ke dasbor', 'Back to dashboard'],
    ['Ke halaman masuk', 'Go to sign in'],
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
