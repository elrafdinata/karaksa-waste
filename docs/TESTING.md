# Tes otomatis KARAKSA WASTE

## Persiapan satu kali
1. Buat database khusus tes (jangan pernah memakai database aplikasi):
   `mysql -u root -e "CREATE DATABASE IF NOT EXISTS karaksa_waste_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"`
2. Tidak perlu mengubah `.env`. `phpunit.xml` memaksa tes memakai `karaksa_waste_test`
   dan memakai pengguna/kata sandi MySQL yang sama dengan `.env`.

## Menjalankan
- Semua tes: `php artisan test`
- Satu berkas: `php artisan test tests/Feature/Finance/CashLedgerTest.php`
- Satu tes: `php artisan test --filter=test_saldo_tidak_boleh_minus`

## Pengaman
`tests/TestCase.php` menghentikan tes SEBELUM tabel dibangun bila database yang dipakai
bukan MySQL atau namanya tidak berakhiran `_test`. Database tes dikosongkan dan dibangun
ulang oleh tes; datanya tidak penting.

## Cakupan
- Buku besar kas dan saldo nasabah: satu pintu, hitungan sen, tidak boleh minus, unik per referensi.
- Alur transaksi kas: maker-checker, idempotensi, reversal, periode tertutup, audit.
- Otorisasi per role (web) dan akun nonaktif.
- API: login, 2FA (sekali pakai, kedaluwarsa, terkunci), token, ganti password, dashboard, notifikasi.

## Belum tercakup
Maggot, lele, inventaris, penarikan/payout, arsip, ekspor laporan, dan balapan dua permintaan
bersamaan (perlu dua proses). Ditambah bertahap bila ada waktu.
