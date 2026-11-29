# KARAKSA WASTE — Aplikasi Android (Fase 10)

Cakupan: masuk (dengan 2FA), dashboard sesuai role, notifikasi (lonceng, filter, tandai dibaca, preferensi), ganti password, tema terang/gelap, bahasa Indonesia/English.
Alur lapangan dan persetujuan lewat HP belum termasuk (opsional, Fase 10b).

## 1. Membuat APK

Di folder `mobile`:

```
flutter build apk --release --split-per-abi
```

Hasil untuk HP 64-bit (hampir semua HP sekarang):

```
build\app\outputs\flutter-apk\app-arm64-v8a-release.apk
```

Atau jalankan `build-apk.cmd` (analyze + test + build sekaligus).

Catatan: APK ini ditandatangani dengan kunci debug bawaan Flutter. Cukup untuk dipasang di HP sendiri. Untuk dibagikan luas atau diunggah ke Play Store dibutuhkan kunci rilis sendiri (Fase 11).

## 2. Memasang di HP

Pilih salah satu:

- **Lewat kabel:** `flutter install --use-application-binary=build\app\outputs\flutter-apk\app-arm64-v8a-release.apk -d ID_HP` (ID dari `flutter devices`). Perintah `flutter install --release` saja gagal karena APK dibuat per arsitektur dan namanya bukan `app-release.apk`.
- **Salin manual:** salin file APK ke HP lewat File Transfer (Explorer) lalu buka dari aplikasi File di HP.
- **Lewat berkas:** kirim APK ke HP (kabel/Drive/WhatsApp ke diri sendiri), buka file-nya, izinkan "Pasang aplikasi dari sumber ini" bila diminta, lalu Pasang.
- HP POCO/Xiaomi kadang menanyakan izin tambahan atau memindai aplikasi; setujui.

## 3. Alamat server

Aplikasi bicara ke server Laravel lewat jaringan.

- HP dan PC harus di Wi-Fi yang sama.
- Jalankan server: `php artisan serve --host=0.0.0.0`
- Di aplikasi (layar masuk, ikon server): isi `http://IP_PC:8000` (IP dari `ipconfig`).
- IP PC bisa berubah bila router memberi alamat baru; ubah lagi di pengaturan server aplikasi.
- Kode verifikasi 2FA lokal tampil di `storage\logs\laravel.log` (MAIL_MAILER=log).

Untuk produksi: pasang di server dengan alamat HTTPS dan SMTP sungguhan (Fase 11), lalu matikan izin HTTP biasa (`usesCleartextTraffic`) di `android/app/src/main/AndroidManifest.xml`.

## 4. Daftar uji di HP

Centang satu per satu:

1. Aplikasi terpasang dengan ikon logo KARAKSA Kelompok 30 dan nama "KARAKSA WASTE".
2. Pengaturan server: `Simpan & uji koneksi` -> "Terhubung".
3. Masuk dengan akun biasa (tanpa 2FA) -> dashboard tampil.
4. Masuk dengan akun 2FA (super admin) -> kode 6 digit -> dashboard.
5. Kode salah -> pesan galat; kirim ulang kode (jeda 30 detik) berfungsi.
6. Password salah -> pesan galat; 5+ kali salah -> pesan terlalu banyak percobaan.
7. Dashboard sama dengan web (kartu, tugas, grafik, stok menipis, aktivitas).
8. Tarik ke bawah memuat ulang dashboard.
9. Lonceng menampilkan jumlah belum dibaca; ketuk -> daftar notifikasi.
10. Muat lebih banyak saat menggulir; filter; tandai dibaca; tandai semua dibaca.
11. Preferensi notifikasi tersimpan dan berpengaruh.
12. Ganti tema dan bahasa; tutup paksa aplikasi lalu buka lagi -> pilihan dan sesi tetap.
13. Mode pesawat (tanpa jaringan): muncul kotak galat dengan petunjuk, bukan crash; setelah jaringan kembali, "Coba lagi" berhasil.
14. Cabut sesi dari web (nonaktifkan akun sebentar) -> aplikasi kembali ke layar masuk dengan pesan sesi berakhir.
15. Putar layar dan tombol Kembali Android berperilaku wajar.
16. Keluar -> kembali ke layar masuk; login ulang berhasil.
17. Ganti password dari Pengaturan -> berhasil; login ulang dengan password baru.

## 5. Keterbatasan yang diketahui

- Belum ada notifikasi dorong (push) saat aplikasi tertutup; angka lonceng diperbarui saat aplikasi dibuka dan tiap 60 detik saat aktif.
- Tautan di notifikasi tidak membuka halaman web; rincian ditampilkan di aplikasi.
- Widget bawaan sistem (mis. pemilih tanggal) tampil bahasa Inggris; belum dipakai di layar mana pun.
- Perlu jaringan; tidak ada mode offline.
