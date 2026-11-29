# Audit keamanan KARAKSA WASTE (Fase 11, paket V3)

Metode: baca kode (route, middleware, unggah/unduh arsip, API auth) + tes otomatis.
Tes yang menjaga hasil ini: `tests/Feature/Security/*` dan `tests/Feature/Api/*`.

## Sudah baik (terbukti tes)
- Semua route non-publik wajib login; semua route web wajib izin modul (`can:`) kecuali daftar login-saja yang tertulis di `RouteProtectionTest`.
- Route baru tanpa login/izin akan menggagalkan tes.
- Maker-checker, saldo tidak minus, idempotensi: lihat tes Finance dan WasteBank.
- Login/2FA/OTP: dibatasi laju, kode sekali pakai, kedaluwarsa 10 menit, terkunci setelah 5 salah, token sementara tidak bisa dipakai di API biasa.
- Unggah arsip: jenis dibaca dari ISI file (bukan nama), ekstensi daftar putih, SVG/HTML/PHP/EXE ditolak, maksimal 10 MB, nama simpan acak (UUID), disk privat tanpa URL publik, unduhan lewat pemeriksaan izin dengan nosniff + no-store.
- Dokumen terbatas hanya untuk pengunggah dan pengelola arsip.

## Temuan dan perbaikan di V3
1. Token penuh bisa memanggil endpoint 2FA (diperbaiki di V2b).
2. Aplikasi belum mengirim header keamanan (X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS lewat HTTPS). Diperbaiki: `app/Http/Middleware/SecurityHeaders.php`, didaftarkan di `bootstrap/app.php`.

## Belum dikerjakan (keputusan/persiapan produksi)
- Content-Security-Policy: butuh rancangan khusus (Alpine + skrip inline). Ditunda.
- 2FA hanya lewat email; di produksi butuh SMTP sungguhan (`php scripts/production-check.php`).
- HTTPS, cookie aman, kunci rilis Android, akun MySQL khusus: lihat `scripts/production-check.php`.
- Akun login nasabah belum ada, jadi pemeriksaan kepemilikan data nasabah belum bisa diuji.
- Tes balapan dua permintaan serentak dan uji penetrasi pihak ketiga belum dilakukan.
