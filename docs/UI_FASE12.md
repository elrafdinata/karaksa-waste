# Fase 12 - UI/UX

## U1 - Fondasi tampilan (gerak, umpan balik, kenyamanan)

Hanya mengubah tampilan. Tidak menyentuh logika uang, stok, atau izin.

| Fitur | Efek yang terlihat |
|---|---|
| Halaman masuk lembut | Isi halaman naik tipis saat dibuka |
| Kartu bisa diklik | Terangkat sedikit saat kursor di atasnya |
| Panel dan kartu | Bayangan tipis agar terasa berlapis |
| Tombol | Terasa ditekan; fokus keyboard jelas |
| Isian | Merah bila salah isi setelah disentuh |
| Tabel | Baris disorot saat kursor lewat |
| Toast | Pesan sukses muncul di pojok dan hilang sendiri (5 detik) |
| Bilah progres | Garis tipis di atas layar saat pindah halaman |
| Tombol memproses | Tombol kirim terkunci dan berputar; mencegah klik ganda |
| Kotak galat | Digulir ke tengah dan bergetar sekali |
| Tema | Pindah terang/gelap tanpa berkedip kasar |
| Tombol `/` | Memfokuskan kotak pencarian atas |
| Kurangi gerakan | Semua gerak mati bila perangkat memintanya |

Untuk pengembang: `window.kwToast('Teks', 'success|error|warning|info')`; kelas `kw-skeleton`, `kw-pulse`;
atribut `data-no-loading` pada form untuk melewati penguncian tombol, `data-kw-keep` pada tombol agar tidak dikunci.

## U2 - Navigasi dan dashboard

- Menu samping dikelompokkan: Operasional, Keuangan dan aset, Layanan, Sistem. Kelompok yang tidak boleh diakses role tidak muncul.
- Daftar menu kini berbasis satu array di `layouts/app.blade.php` (izin, rute, ikon); izin dan rute sama persis dengan sebelumnya.
- Menu aktif punya penanda di sisi kiri; ikon bereaksi saat disorot; kartu kecil di dasar menu.
- Dashboard: sapaan sesuai jam, lencana role dan tanggal, jumlah pekerjaan menunggu dengan tombol langsung ke daftarnya.
- Kartu ringkasan masuk bertahap; grafik batang tumbuh dengan animasi dan garis bantu; aktivitas jadi lini masa; keadaan kosong ramah.

## U3 - Halaman masuk dan autentikasi

- Tata letak dua sisi (`layouts/guest.blade.php`): kiri suasana bank sampah (daun, tiga manfaat program, nama kelurahan), kanan kartu isian. Di layar sempit sisi kiri diganti merek ringkas.
- Berlaku untuk: masuk, verifikasi dua langkah, lupa password, buat password baru, dan semua halaman galat (403, 404, 419, 429, 500, 503).
- Masuk: tombol tampilkan/sembunyikan password dan peringatan Caps Lock; ganti bahasa dan tema tersedia sebelum masuk.
- Verifikasi: kolom kode besar bergaya angka.
- Halaman galat tidak butuh aset hasil build (jatuh kembali ke `karaksa.css` bila `public/build` belum ada).
- Nama isian, rute, dan aturan keamanan tidak berubah.

## U3b - Identitas KKN UNTARA Kelompok 30

- Logo KARAKSA Kelompok 30 (dipotong bulat dari logo milik kelompok) menggantikan ikon daun di menu samping, halaman masuk, dan ikon tab browser. Berkas: `public/images/logo-karaksa.png` dan `logo-karaksa-sm.png`.
- Halaman masuk: kartu identitas di dasar sisi kiri (KKN UNTARA, Kelompok 30, 2026, Universitas Tangerang Raya, Kadu Agung, Kec. Tigaraksa).
- Menu samping: "KKN UNTARA · Kelompok 30"; dasar halaman masuk: "KKN UNTARA Kelompok 30".

## U4 - Form, tabel, dan dialog (semua modul)

Diterapkan lewat gaya global, jadi seluruh halaman ikut tanpa diubah satu per satu.

- **Dialog konfirmasi bertema** menggantikan kotak `confirm()` bawaan browser (sekitar 50 tombol: setujui, batalkan, tutup periode, bayar, terima barang, dan lainnya). Tombol bahaya (batalkan, hapus, tolak, nonaktifkan) berwarna merah. Esc atau klik latar = batal. Teks pesan sama persis dengan sebelumnya; bila gagal dibaca, konfirmasi bawaan browser tetap bekerja.
- **Isian**: tinggi nyaman, sorotan saat kursor lewat, penanda disabled, panah pilihan sendiri, kotak centang senada, tombol pilih berkas bergaya, kalender dan daftar pilihan ikut tema gelap.
- **Kolom teks panjang**: penghitung karakter (bila ada batas) dan tumbuh otomatis.
- **Tabel**: kepala tabel berlatar lembut, angka rata (tabular), baris disorot saat kursor lewat.
- **Keadaan kosong**: ikon daun pada kotak "belum ada data".
- **Layar sempit**: isian lebih tinggi dan berukuran 16px agar tidak memicu zoom otomatis.

Untuk pengembang: `window.kwConfirm('Pesan', true|false).then(ok => ...)`.

## U5 - Layar sempit dan PWA

- **Bilah menu bawah** (hanya layar sempit): Dashboard, dua modul utama sesuai izin role (Bank Sampah, Pemilahan, Keuangan, Maggot, Inventaris, Nasabah), Notifikasi dengan angka belum dibaca, dan Menu (membuka laci).
- **Header** tidak sesak: tombol bantuan dan pilihan bahasa pindah ke menu profil di layar sempit.
- **Laci menu**: halaman di belakangnya tidak ikut bergulir; geser ke kiri untuk menutup.
- **Penanda online/offline**: toast saat koneksi hilang atau kembali.
- **Aplikasi terpasang**: tepi layar berponi dihormati; efek "hover" menempel di layar sentuh dimatikan.
