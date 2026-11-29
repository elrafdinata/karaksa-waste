# Laporan validasi Fase 11

| Paket | Isi | Bukti |
|---|---|---|
| V1 | Cadangan dan pulihkan database | Diuji pemilik: `backup.ps1` dan `restore-test.ps1` lolos (jumlah baris cocok, DB sementara dibuang) |
| V2 | Tes otomatis Laravel | 72 tes lolos pada database `karaksa_waste_test` (kas, saldo nasabah, maker-checker, otorisasi per role, API) |
| V3 | Audit keamanan | 94 tes lolos total. Temuan diperbaiki: token penuh bisa memanggil endpoint 2FA; belum ada header keamanan |
| V4 | Performa dasar data besar | Dijalankan pemilik, dilaporkan "semuanya oke" (tabel laporan tidak dikirim ke asisten) |
| V5 | UAT dan penutupan | UAT: lihat `docs/UAT_SKENARIO.md` (diisi pemilik) |

## Cakupan tes otomatis
Buku besar kas dan saldo nasabah, alur transaksi kas, otorisasi 10 role, API login/2FA/token/password/dashboard/notifikasi,
unggah dan unduh arsip, header keamanan, audit seluruh route (login dan izin wajib).

## Belum diuji otomatis
Maggot, lele, inventaris, payout/penarikan, ekspor laporan, dua permintaan serentak pada saldo yang sama,
uji penetrasi pihak ketiga, dan akun login nasabah (belum ada).

## Risiko yang diterima/ditunda
CSP, SMTP produksi, HTTPS, kunci rilis Android, kata sandi uji UAT di database pengembangan (dinonaktifkan setelah UAT).
