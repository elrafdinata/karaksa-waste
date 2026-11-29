# Backup dan pemulihan — KARAKSA WASTE

## Yang dibackup

| Berkas di folder backup | Isi |
|---|---|
| `database.sql` | Seluruh database (struktur, data, routine, trigger) |
| `archive-files.zip` | Berkas arsip/lampiran (`storage/app/private/archive`) |
| `env.backup` | Salinan `.env`, termasuk `APP_KEY` (wajib sama saat pemulihan) |
| `manifest.json` | Ukuran, checksum SHA256, dan jumlah baris tiap tabel |

Lokasi: `storage\backups\<tanggal-jam>\`. Folder ini otomatis diabaikan git.

## Membuat backup

```
powershell -NoProfile -ExecutionPolicy Bypass -File scripts\backup.ps1
```

Lalu **salin folder backup ke tempat lain** (flashdisk atau Drive pribadi). Satu salinan di komputer yang sama bukan backup yang aman. Isinya data sensitif; jangan dibagikan.

Kapan: sebelum update besar, sebelum menjalankan migrasi, sebelum commit besar, dan rutin (mis. mingguan).

## Menguji pemulihan (tidak mengubah data asli)

```
powershell -NoProfile -ExecutionPolicy Bypass -File scripts\restore-test.ps1
```

Skrip memuat backup terbaru ke database sementara `<nama>_restore_test`, membandingkan jumlah baris tiap tabel dengan database asli, lalu menghapus database sementara. Hasil `LOLOS` berarti backup layak dipakai. Jalankan saat tidak ada orang yang sedang mencatat transaksi agar perbandingan akurat.

## Memulihkan sungguhan (darurat)

Lakukan hanya bila data asli rusak/hilang, dan setelah membuat backup terbaru dari kondisi sekarang.

1. Hentikan aplikasi (tutup `php artisan serve` atau matikan web server).
2. Pulihkan `.env` dari `env.backup` bila perlu (pastikan `APP_KEY` sama).
3. Pulihkan database ke database kosong:
   ```
   mysql -u root -e "DROP DATABASE nama_db; CREATE DATABASE nama_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   mysql -u root --default-character-set=utf8mb4 nama_db -e "source C:/laragon/www/karaksa-waste/storage/backups/TANGGAL-JAM/database.sql"
   ```
   (Ganti `nama_db` dengan `DB_DATABASE` di `.env`; tambahkan `-p` bila root memakai kata sandi. Gunakan garis miring `/` pada jalur setelah `source`.)
4. Pulihkan berkas arsip:
   ```
   powershell -NoProfile -Command "Expand-Archive -Force storage\backups\TANGGAL-JAM\archive-files.zip -DestinationPath storage\app\private\archive"
   ```
5. `php artisan optimize:clear`, jalankan aplikasi, dan periksa dashboard serta satu transaksi terakhir.

## Catatan

- Skrip memakai `mysqldump`/`mysql` dari PATH atau dari `C:\laragon\bin\mysql\...`.
- Kata sandi database dikirim lewat variabel lingkungan sementara, tidak tampil di baris perintah.
- Bila `ARCHIVE_DISK` di `.env` diarahkan ke folder lain, salin folder itu secara manual.
- Backup lama tidak dihapus otomatis; hapus sendiri yang sudah tidak perlu.
