# KARAKSA WASTE

Sistem manajemen **Bank Sampah, Maggot (BSF), dan Budidaya Lele** untuk Desa Kadu Agung, dibangun dalam program
**KKN UNTARA Kelompok 30** (Universitas Tangerang Raya, 2026).

Satu basis data dan satu aturan bisnis dipakai bersama oleh **panel web (Laravel)** dan **aplikasi Android (Flutter)**.
Alamat utama web hanya berisi profil aplikasi, toko stok, dan unduhan APK; **masuk sistem hanya lewat aplikasi Android**.

> Siklus yang dikelola: sampah organik dari nasabah → pakan maggot → pakan lele → hasil panen dijual → masuk kas.

<!--
Tambahkan tangkapan layar di docs/screenshots lalu tampilkan di sini, misalnya:
![Dashboard](docs/screenshots/dashboard.png)
-->

## Fitur

| Area | Isi |
|---|---|
| **Bank sampah** | Nasabah, setoran sampah, pemilahan, rekening/saldo nasabah, penarikan |
| **Maggot** | Batch, panen, stok fisik per batch (buku pergerakan), penjualan, penebusan, pakan lele |
| **Lele** | Kolam, penebaran, panen, penjualan (dibatasi sisa hasil panen) |
| **Keuangan** | Kas, rekonsiliasi, laporan keuangan, kemitraan dan dana |
| **Inventaris** | Barang, lokasi, mutasi stok, pengadaan, stok opname |
| **Operasional** | Log harian, pengumuman, tiket, arsip digital, pusat bantuan, peta fasilitas, evaluasi layanan |
| **Laporan** | Operasional, keuangan, kemitraan, dana, inventaris, audit; ekspor PDF dan Excel |
| **Toko publik** (`/toko`) | Stok lele dan maggot langsung dari data aplikasi (diperbarui otomatis), pesanan lewat WhatsApp pengurus |
| **Landing publik** (`/`) | Profil aplikasi, angka dampak dan penjualan agregat (tanpa data pribadi), unduh APK |
| **Aplikasi Android** | Login dengan kode verifikasi email, lupa password lewat kode email, pembaruan otomatis, izin yang dijelaskan dulu |

## Keamanan

- Login hanya lewat aplikasi; **2FA kode email untuk semua role**; kode 6 digit, sekali pakai, maksimal 5 kali salah.
- **Lupa password** di aplikasi: email → kode → password baru; semua sesi lama dicabut setelah ganti.
- Sesi otomatis berakhir setelah **10 menit tanpa aktivitas**; polling lonceng tidak dihitung sebagai aktivitas.
- Hak akses per role/izin modul; semua rute dijaga oleh tes otomatis (`RouteProtectionTest`).
- Log audit untuk tindakan penting; data pembeli tidak pernah tampil di halaman publik.
- APK versi lama diblokir server (`min_build`) sampai diperbarui.
- Kata sandi dan kode disimpan sebagai hash; tidak ada rahasia di repositori (lihat `scripts/cek-repo.php`).

## Teknologi

- **Backend:** Laravel 13 (PHP 8.3+), arsitektur modular di `app/Modules/*`, MySQL, Sanctum, DomPDF, PhpSpreadsheet
- **Web:** Blade, Tailwind CSS 4, Alpine.js, Vite; PWA
- **Mobile:** Flutter (Android), WebView untuk antarmuka web dengan masuk-otomatis lewat tiket sekali pakai
- **Tes:** PHPUnit/Pest (150+ tes fitur dan keamanan), `flutter test`

## Struktur

```
app/Modules/        modul domain (WasteBank, OrganicMaggot, Catfish, Finance, Inventory, ...)
app/Http, app/Support  lapisan bersama (middleware, ringkasan publik, stok toko)
database/           migrasi dan seeder
resources/, public/ tampilan, CSS/JS, landing dan toko
mobile/             aplikasi Flutter
scripts/            skrip bantu (rilis APK, paket hosting, pemeriksa repo)
tests/              tes fitur, keamanan, dan render halaman
```

## Menjalankan secara lokal

```bash
composer install
cp .env.example .env && php artisan key:generate
# atur DB_* di .env, lalu:
php artisan migrate
php artisan db:seed --class=RoleSeeder
php artisan karaksa:create-super-admin
npm install && npm run build
php artisan serve
```

Variabel penting di `.env`: `DB_*`, `MAIL_*` (kode verifikasi dikirim lewat email), `SHOP_WHATSAPP` (nomor WhatsApp untuk pesanan toko, format `62812...`).

## Tes

```bash
php artisan test
cd mobile && flutter analyze && flutter test
```

Tes memakai basis data terpisah (`karaksa_waste_test`) dengan pengaman agar tidak menyentuh data asli.

## Membangun APK dan merilis

```bash
php scripts/release-android.php <versi> <build> <min_build> "catatan"
cd mobile && build-apk.cmd
```

Hasilnya diunggah ke `public/unduh/` bersama `version.json`; aplikasi memeriksa pembaruan otomatis.

## Pemasangan di hosting (cPanel)

Aset dibuild di laptop (`scripts/paket-hosting.cmd` menghasilkan zip siap unggah), lalu di server:
`unzip -o`, `php artisan migrate --force`, `php artisan optimize`. Tidak perlu Node di server.

## Tim

KKN UNTARA Kelompok 30, Desa Kadu Agung, 2026.
