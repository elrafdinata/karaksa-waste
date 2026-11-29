# Kesiapan produksi KARAKSA WASTE

Periksa otomatis (hanya membaca): `php scripts\production-check.php --env=<berkas .env server>`.
Semua baris harus [OK] sebelum dipakai nyata. Daftar di bawah adalah hal yang BELUM ada saat ini.

## 1. Hal yang harus dipilih pemilik (belum ada)
- [ ] Domain dan hosting/VPS (butuh riset harga saat dipilih; jangan memilih tanpa membandingkan).
- [ ] Penyedia email (SMTP) untuk kode 2FA dan reset password. Tanpa ini, Super Admin, Admin Operasional,
      dan Bendahara tidak bisa masuk di produksi karena kodenya hanya ditulis ke log.
- [ ] Siapa pengelola server dan siapa yang memegang cadangan.

## 2. Pengaturan `.env` server
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-asli`
- [ ] `APP_KEY` baru dibuat di server (`php artisan key:generate`); jangan menyalin dari komputer pengembangan
- [ ] `LOG_LEVEL=warning`
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
- [ ] `MAIL_MAILER=smtp` + host/port/pengguna/kata sandi/`MAIL_FROM_ADDRESS` domain sendiri
- [ ] Database: pengguna MySQL khusus aplikasi (bukan root), kata sandi kuat; database terpisah dari pengembangan dan tes
- [ ] Tidak ada seeder data contoh. Buat Super Admin produksi dengan kata sandi baru dan wajib ganti

## 3. Server dan HTTPS
- [ ] Sertifikat HTTPS aktif; HTTP dialihkan ke HTTPS
- [ ] Dokumen root web server menunjuk ke folder `public`, bukan akar proyek
- [ ] `php artisan migrate --force` (bukan `migrate:fresh`), lalu `php artisan config:cache route:cache view:cache`
- [ ] Izin tulis hanya untuk `storage` dan `bootstrap/cache`
- [ ] Zona waktu Asia/Jakarta
- [ ] `composer install --no-dev --optimize-autoloader`, `npm run build` (berkas `public/build` ikut ke server)

## 4. Cadangan
- [ ] Jadwalkan `scripts\backup.ps1` (atau padanannya di server Linux) harian; simpan salinan di luar server
- [ ] Uji pulihkan berkala dengan `scripts\restore-test.ps1` (kebijakan: harian 7 hari, mingguan 4 minggu, bulanan 12 bulan)
- [ ] Cadangan berisi data pribadi: simpan terenkripsi, jangan dibagikan

## 5. Aplikasi Android
- [ ] Setelah HTTPS aktif: hapus `usesCleartextTraffic="true"` di `mobile/android/app/src/main/AndroidManifest.xml`
- [ ] Isi alamat server produksi sebagai bawaan aplikasi
- [ ] Buat kunci rilis (sekali, simpan aman di luar repository, dan cadangkan; kalau hilang, aplikasi tidak bisa diperbarui):
      `keytool -genkey -v -keystore karaksa-release.jks -keyalg RSA -keysize 2048 -validity 10000 -alias karaksa`
- [ ] Tandatangani build rilis dengan kunci itu (paket terpisah saat dibutuhkan)

## 6. Sebelum dan sesudah peluncuran
- [ ] UAT lulus (`docs/UAT_SKENARIO.md`) dan akun `uat_*` dinonaktifkan
- [ ] `php artisan test` hijau; `vendor\bin\phpunit -c phpunit.performance.xml` tanpa MASALAH
- [ ] Pelatihan singkat operator; siapkan kontak bila ada masalah
- [ ] Rencana kembali (rollback): cadangan basis data sebelum rilis + versi kode sebelumnya
- [ ] Pantau log galat minggu pertama

## 7. Keputusan terbuka yang diketahui
- Ambang nominal persetujuan bertingkat, tarif, dan rasio konversi: diisi pemilik saat operasional.
- Content-Security-Policy ditunda; akun login nasabah, push notification, dan mode offline belum ada.
