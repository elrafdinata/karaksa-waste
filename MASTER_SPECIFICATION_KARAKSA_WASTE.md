# MASTER SPECIFICATION KARAKSA WASTE

**Dokumen Induk Kebutuhan, Desain Database, Arsitektur Sistem, dan Roadmap**  
Versi: 1.0 — Baseline per 12 November 2026  
Status: Spesifikasi lengkap; Fase 1 sampai 10 selesai dan Diuji manual (D4 lolos); Fase 11 (validasi akhir) selesai: V1 sampai V6 lolos dan UAT bagian A sampai J lolos tanpa butir gagal (116 tes otomatis lolos); Fase 12 (UI/UX web, paket U1 sampai U6) selesai dan lolos uji pemilik (lihat 17.20); BELUM ada commit untuk Fase 1 sampai 12 (menunggu persetujuan eksplisit pemilik untuk satu commit besar)  
Pemilik proyek: KKN Kelompok 30 UNTARA — KARAKSA  
Lokasi program: Kelurahan Kadu Agung, Kecamatan Tigaraksa, Kabupaten Tangerang, Banten

> Dokumen ini adalah sumber kebenaran kebutuhan dan rancangan KARAKSA WASTE. Isi yang belum diputuskan harus ditandai sebagai TBD/keputusan terbuka, bukan diisi dengan asumsi yang diklaim telah disetujui. Kondisi repository dan implementasi aktual tetap menjadi bukti utama status pengerjaan.

---

# DAFTAR ISI

1. Identitas, visi, dan tujuan
2. Ruang lingkup dan prinsip produk
3. Pengguna, role, dan hak akses
4. Modul dan spesifikasi fungsional
5. Aturan bisnis dan alur operasional
6. Keuangan, saldo, dan integritas transaksi
7. MASTER DATABASE DESIGN
8. MASTER SYSTEM ARCHITECTURE
9. UI/UX dan design system
10. Keamanan, privasi, audit, dan backup
11. Integrasi eksternal
12. Pelaporan dan analitik
13. Website publik — fase lanjutan
14. MASTER DEVELOPMENT ROADMAP
15. Kriteria penerimaan dan definisi selesai
16. Keputusan yang telah ditetapkan dan hal yang masih TBD
17. Catatan progres dan session handover

---

# 1. IDENTITAS, VISI, DAN TUJUAN

## 1.1 Identitas

- Nama sistem: KARAKSA WASTE.
- Inisiator: KKN Kelompok 30 Universitas Tangerang Raya (UNTARA).
- Wilayah implementasi awal: Kelurahan Kadu Agung, Kecamatan Tigaraksa.
- Jenis produk: sistem informasi operasional pengelolaan sampah berbasis web dan aplikasi Android.
- Bahasa utama: Bahasa Indonesia; Bahasa Inggris tersedia.
- Zona waktu operasional: Asia/Jakarta (WIB).

## 1.2 Visi

Mendukung pengelolaan sampah yang tertib, terukur, transparan, dan berkelanjutan melalui pencatatan terintegrasi dari penerimaan sampah, pemilahan, bank sampah, pengolahan organik/maggot, budidaya lele, residu, inventaris, kemitraan, hingga keuangan.

## 1.3 Tujuan

1. Menyediakan satu sistem operasional terpusat.
2. Menghindari pencatatan ganda dan perbedaan data antarbagian.
3. Menyimpan riwayat transaksi dan perubahan yang dapat diaudit.
4. Menghubungkan arus material, saldo nasabah, stok fisik, dan keuangan secara benar.
5. Menyediakan informasi yang relevan bagi petugas, pengelola, dan nasabah.
6. Menjadi fondasi bagi website informasi publik pada fase berikutnya.

## 1.4 Batas pemisahan

KARAKSA WASTE adalah sistem operasional masyarakat. Sistem ini **terpisah** dari Sistem Absensi KKN dan sistem manajemen internal KKN. Data, akun, database, dan repository kedua proyek tidak boleh dicampur.

---

# 2. RUANG LINGKUP DAN PRINSIP PRODUK

## 2.1 Platform

- Backend dan business logic: Laravel.
- Database: MySQL.
- Web application: Laravel Blade, Tailwind CSS, Alpine.js.
- Android application: Flutter.
- PWA: web app yang dapat dipasang melalui browser.
- Grafik: Chart.js.
- Ekspor: PDF, Excel, CSV.
- Protokol: HTTPS wajib pada deployment.
- Satu backend Laravel, satu database operasional, satu sumber business logic untuk Web, PWA, dan Flutter.
- Rilis awal online-only; transaksi offline tidak didukung.

## 2.2 Arsitektur produk

Gunakan **Laravel Modular Monolith**, bukan microservices. Modul dipisahkan secara logis di dalam satu aplikasi dan satu database. Integrasi antarmodul menggunakan service/domain layer dan event internal yang terkontrol. API dipakai oleh Flutter dan dapat dipakai frontend lain.

## 2.3 Prinsip utama

- Single source of truth.
- Tidak ada input ulang untuk data yang sudah dihasilkan modul sebelumnya.
- Setiap transaksi penting memiliki ID unik dan jejak audit.
- Saldo uang, kredit non-tunai, dan stok fisik adalah tiga hal berbeda.
- Tidak boleh ada saldo/stok negatif.
- Perubahan transaksi terkonfirmasi dilakukan melalui reversal/adjustment, bukan menghapus riwayat.
- Transaksi lintas ledger harus atomik.
- Akses mengikuti role, kepemilikan data, dan ruang lingkup modul.
- Data dan dokumen tidak boleh dibuka hanya karena URL diketahui.
- Gunakan nilai, tarif, ambang, dan konfigurasi yang dapat diatur oleh pihak berwenang; jangan menebak harga pasar.

## 2.4 Ruang lingkup rilis aplikasi

Termasuk:

- Dashboard dan modul operasional.
- Nasabah dan dua jenis saldo.
- Pemilahan dan alur sampah.
- Bank sampah.
- Organik dan maggot.
- Budidaya lele.
- Residu.
- Keuangan terpusat.
- Kemitraan/bantuan.
- Inventaris dan stok.
- Pengguna, role, keamanan, audit.
- Laporan, arsip digital, notifikasi, pengaduan, pengumuman, pusat bantuan, evaluasi, peta fasilitas sederhana.
- Web responsif, PWA, Flutter APK.

Di luar rilis aplikasi awal:

- Website publik lengkap, CMS publik, donasi online, e-commerce, dan checkout publik. Semuanya masuk fase setelah aplikasi operasional stabil.
- Integrasi API eksternal mitra.
- Transaksi offline.

---

# 3. PENGGUNA, ROLE, DAN HAK AKSES

## 3.1 Role sistem

1. Super Admin
2. Admin Operasional
3. Petugas Pemilahan
4. Petugas Bank Sampah
5. Operator Maggot
6. Operator Lele
7. Petugas Residu
8. Bendahara/Keuangan
9. Petugas Kemitraan
10. Nasabah

Satu akun dapat memiliki beberapa role. Role utama menentukan dashboard awal. Role tambahan memberikan akses ke modul terkait. Super Admin menetapkan role utama.

## 3.2 Model izin

Izin ditentukan oleh role, bukan konfigurasi izin bebas per akun. Seorang pengguna dengan beberapa role memperoleh gabungan izin role-role tersebut. Definisi izin hanya diubah melalui konfigurasi sistem oleh pihak pengembang/otoritas sistem.

Matriks granular perlu mencakup:

- view
- create
- edit
- submit
- approve
- reject
- reverse/adjust
- export
- manage
- administer

Aksi persetujuan berisiko tinggi menerapkan maker-checker: pembuat transaksi tidak boleh menyetujui transaksi yang dibuatnya sendiri.

## 3.3 Batas kewenangan

- Super Admin: pengaturan sistem, pengelolaan seluruh role/pengguna, pengawasan global, backup, maintenance, audit, konfigurasi.
- Admin Operasional: administrasi operasional sesuai kewenangan; tidak boleh membuat Super Admin atau memberi kewenangan di atas dirinya.
- Petugas Pemilahan: penerimaan, timbang, pemilahan, pencatatan hasil dan rute.
- Petugas Bank Sampah: nasabah, setoran bernilai, saldo bank sampah, proses terkait sesuai izin.
- Operator Maggot: penerimaan bahan organik dari alur pemilahan, batch budidaya, panen, distribusi, penjualan, dan pemakaian.
- Operator Lele: kolam, bibit, pakan, pertumbuhan, kematian, panen, penjualan.
- Petugas Residu: pencatatan residu dan pengelolaan sesuai prosedur yang aman dan patuh aturan.
- Bendahara/Keuangan: kas, pembayaran, anggaran, pengeluaran, laporan keuangan, verifikasi transaksi.
- Petugas Kemitraan: mitra, bantuan, sponsor, dokumentasi, dan pemantauan penggunaan.
- Nasabah: hanya profil, saldo, riwayat, permintaan, dan informasi miliknya.

## 3.4 Pembuatan akun

- Super Admin dan Admin Operasional dapat membuat akun internal sesuai batas kewenangan.
- Admin Operasional tidak dapat membuat Super Admin.
- Akun nasabah dapat dibuat Admin Operasional atau Petugas Bank Sampah yang memiliki izin; aktivasi langsung, tanpa persetujuan Super Admin.
- Setiap nasabah memiliki ID anggota unik.
- Cegah akun/anggota ganda melalui pemeriksaan identitas dan kontak sesuai kebijakan data minimization.
- Akun tidak aktif tidak dapat login.

## 3.5 Login dan autentikasi

- Login menggunakan username atau email dan password.
- Username dan email harus unik.
- Password minimal 10 karakter dan wajib mengandung huruf serta angka; simbol dianjurkan.
- Tolak password umum/lemah.
- Password disimpan dengan hashing Laravel yang aman.
- Pengguna diminta mengganti password pada login pertama.
- Reset password melalui tautan email terdaftar terlebih dahulu; OTP WhatsApp dapat menjadi pengembangan lanjutan bila provider dan anggaran tersedia.
- Reset/OTP harus sekali pakai, memiliki masa berlaku, rate limit, dan audit.
- 2FA wajib bagi Super Admin, Admin Operasional, dan Bendahara; opsional role lain. Jika satu akun memiliki role yang mewajibkan 2FA, 2FA wajib.
- Kanal OTP melalui email/WhatsApp terverifikasi sesuai ketersediaan provider.

## 3.6 Session dan perangkat

- Timeout tidak aktif: 15 menit untuk Super Admin/Admin Operasional/Bendahara; 30 menit untuk role lain.
- Jika multi-role, gunakan timeout paling ketat.
- Tampilkan peringatan sebelum sesi habis.
- Pengguna dapat melihat dan mengakhiri sesi miliknya yang lain.
- Super Admin dapat memantau dan mengakhiri sesi pengguna.
- Admin Operasional hanya jika memiliki izin.
- Simpan metadata sesi: perangkat/browser/OS, IP, perkiraan lokasi IP bila tersedia, waktu login terakhir, status sesi. Jangan mengklaim lokasi IP sebagai lokasi presisi.

## 3.7 Deaktivasi dan penghapusan

- Nonaktifkan akun terlebih dahulu.
- Riwayat transaksi penting tetap dipertahankan.
- Penghapusan permanen hanya untuk akun tanpa riwayat penting dan setelah peninjauan.
- Lindungi akun Super Admin terakhir agar tidak dapat dinonaktifkan/dihapus tanpa prosedur pemulihan aman.

---

# 4. MODUL DAN SPESIFIKASI FUNGSIONAL

## 4.1 Dashboard

Dashboard role-based, ringkas dan informatif. Layout tetap ditentukan sistem, bukan dapat dikustomisasi pengguna. Menampilkan statistik penting, grafik utama, aktivitas terbaru, notifikasi, dan tugas yang memerlukan tindakan. Role utama menentukan dashboard; role tambahan menambah menu.

## 4.2 Pemilahan Sampah — pusat penerimaan

- Menjadi titik awal alur material.
- Petugas menerima sampah dari rumah tangga, UMKM, dan mitra/lembaga.
- Catat sumber/nasabah, waktu, jenis, berat, petugas, dan bukti bila diperlukan.
- Timbang dan pilah berdasarkan kategori.
- Hasil pemilahan otomatis mengalir ke modul terkait.
- Hindari timbang dan input ulang untuk alur yang sama.
- Kategori: material bernilai, organik/basah, residu, B3/khusus.
- Tarif material bernilai harus dapat dikonfigurasi per jenis dan periode; nilai aktual ditentukan berdasarkan kesepakatan pembeli/riset lokal, bukan angka asumsi.
- B3/limbah khusus dicatat terpisah dan diarahkan ke penanganan yang sesuai.

## 4.3 Bank Sampah

- Menangani material daur ulang bernilai dan saldo nasabah dalam rupiah.
- Saldo Bank Sampah (Rp) merupakan kewajiban sistem kepada nasabah, bukan pendapatan atau laba.
- Setoran menambah saldo setelah verifikasi.
- Nasabah dapat melihat saldo dan riwayat.
- Penarikan minimum Rp5.000.
- Permintaan penarikan berstatus pending tidak mengurangi saldo.
- Saldo dikurangi setelah persetujuan dan pembayaran benar-benar diselesaikan.
- Nasabah dapat memilih menyimpan saldo atau mencairkan sesuai kebijakan.
- Konversi saldo bank sampah ke maggot belum dipastikan sebagai metode pembayaran penebusan maggot; jangan aktifkan tanpa keputusan/configuration yang sah.
- Tidak ada masa kedaluwarsa saldo yang ditetapkan.

## 4.4 Pengelolaan Organik dan Maggot

- Bahan organik yang memenuhi kriteria diarahkan dari pemilahan.
- Kredit Maggot dihitung dari jenis dan berat bahan organik yang diterima.
- Tarif konversi dapat diatur; nilai harus didasarkan pada kapasitas, biaya, dan ekonomi operasional lokal.
- Saldo Maggot adalah kredit non-tunai nasabah, bukan stok fisik.
- Penebusan minimum 0,5 ons (50 gram).
- Jenis produk: maggot segar, kering, atau olahan.
- Penebusan mengurangi saldo kredit dan stok batch fisik secara atomik.
- Stok maggot per batch: sumber, tanggal, panen, berat, bentuk produk, lokasi, dan riwayat pergerakan.
- Pemakaian untuk pakan lele, penjualan, penebusan, susut, rusak, dan kedaluwarsa dicatat sebagai pergerakan stok.
- Tidak boleh stok negatif.
- Saldo kredit dan stok fisik wajib ditampilkan terpisah.
- Ketentuan apakah penebusan dapat memakai Saldo Maggot saja atau metode lain masih TBD.

## 4.5 Budidaya Lele

- Data kolam, kapasitas, bibit, tanggal tebar, jumlah awal, pakan, pertumbuhan, kematian, panen, dan penjualan.
- Populasi dapat berupa estimasi bila tidak dihitung satu per satu; tandai jelas sebagai estimasi.
- Pemakaian maggot sebagai pakan terhubung ke stok batch.
- Penjualan hasil panen masuk ke keuangan.
- Catat susut/kematian dan alasan.

## 4.6 Pengelolaan Residu

- Catat berat, sumber, tanggal, kategori, lokasi, tindakan, petugas, dan bukti.
- Residu tidak memiliki saldo/kredit nasabah.
- Penanganan harus memenuhi ketentuan lingkungan dan keselamatan.
- Jangan membakar B3, limbah elektronik, baterai, PVC, atau bahan yang berbahaya. Fitur tungku/pembakaran tidak boleh memberi instruksi operasi yang berbahaya; implementasi hanya setelah kajian dan izin/ketentuan yang berlaku.

## 4.7 Keuangan Terpusat

- Mengonsolidasikan transaksi kas dari seluruh modul melalui transaction hub.
- Pemasukan: penjualan material, maggot, lele, pendapatan lain, bantuan, hibah, donasi, sponsor, kemitraan.
- Pengeluaran: pakan, bibit, bahan, operasional, pembelian, pembayaran saldo nasabah, dan biaya sah lainnya.
- Pisahkan ledger kas, kewajiban saldo nasabah, kredit maggot non-tunai, dan stok fisik.
- Setiap transaksi terhubung ke modul sumber dan ID transaksi.
- Tidak boleh memasukkan ulang transaksi yang sudah dihasilkan modul.
- Laporan harus membedakan kas dan non-kas.
- Koreksi transaksi terkonfirmasi dilakukan melalui reversal/adjustment dengan alasan dan jejak audit.

## 4.8 Kemitraan dan bantuan

- Data mitra, PIC, jenis dukungan, modul tujuan, nilai/estimasi nilai, tanggal diterima, tujuan, bukti, status, penggunaan, dan sisa.
- Dukungan: uang, barang, jasa, sponsor, atau dukungan operasional.
- Bantuan uang masuk ledger kas.
- Barang donasi masuk inventaris/stok setelah penerimaan dan pemeriksaan; bukan pendapatan kas.
- Dana terikat tidak boleh dialihkan otomatis.
- Sisa dana hanya boleh dialihkan jika perjanjian pemberi bantuan mengizinkan, disetujui pihak berwenang, dan dicatat sebagai mutasi alokasi dengan audit trail. Mutasi bukan pendapatan baru.
- Bantuan DPL/mitra dapat mendukung seluruh modul.

## 4.9 Stok dan inventaris

Kategori:

1. Inventaris umum/aset pakai ulang: timbangan, karung, sarung tangan, sekop, ember, wadah, alat kebersihan/administrasi.
2. Persediaan operasional: pakan, bibit, bahan tambahan, kemasan, karung, perlengkapan pemilahan.
3. Stok maggot: per batch dan bentuk produk.
4. Stok budidaya lele: per kolam, bibit, estimasi populasi, kematian, panen.
5. Persediaan hasil pemilahan: PET, kardus, kertas, logam, minyak jelantah, dan material bernilai lainnya.

Fitur:

- Kode otomatis kategori-tahun-nomor urut, contoh INV-2026-0001, OPS-2026-0001, MAG-2026-0001, LEL-2026-0001, SAM-2026-0001.
- Nomor unik, tidak digunakan ulang; tahun mengikuti tanggal pencatatan awal; urutan per kategori.
- Barcode/QR disiapkan; format final TBD.
- Riwayat masuk/keluar/transfer/rusak/hilang/koreksi mencatat aktor, waktu, jumlah, sumber, tujuan, alasan.
- Pengadaan: permintaan -> pemeriksaan anggaran -> persetujuan -> pembelian -> konfirmasi penerimaan -> stok bertambah dan pengeluaran kas dicatat. Persetujuan saja tidak menambah stok.
- Maker-checker untuk persetujuan pengadaan penting.
- Barang donasi dicatat dengan donor, jumlah, nilai estimasi, tanggal, modul, kondisi, bukti.
- Pengeluaran stok: item penting/bernilai tinggi dicatat setiap kejadian; barang kecil dapat dicatat per kejadian atau rekap harian/mingguan sesuai kebijakan.
- Kerusakan/kehilangan: koreksi kecil bernilai rendah dapat langsung sesuai izin; kerugian besar memerlukan pemeriksaan/persetujuan.
- Barang yang dapat diperbaiki diberi status Dalam Perbaikan.
- Stok opname: mingguan untuk pakan, maggot, material hasil pemilahan; bulanan untuk persediaan umum dan inventaris; ad hoc bila perlu. Hasil hitung fisik tidak langsung mengubah stok. Selisih perlu alasan, bukti, dan persetujuan koreksi besar.
- Lokasi fleksibel; contoh Gudang Utama, Area Bank Sampah, Area Budidaya Maggot, Area Kolam Lele, Area Residu. Lokasi yang masih memiliki stok tidak dapat dihapus.
- Transfer lokasi mengurangi lokasi asal dan menambah tujuan; total stok tidak berubah.
- Peminjaman aset penting: peminjam, role, jumlah, tanggal, estimasi kembali, kondisi sebelum/sesudah, pengembalian, audit. Barang dipinjam tidak dianggap hilang.
- Ambang minimum dapat ditetapkan Admin. Setelah data konsumsi tersedia, sistem dapat memperkirakan kebutuhan dan memberi peringatan stok rendah/habis serta saran pembelian.

## 4.10 Pengguna, keamanan, dan administrasi

- Manajemen akun, multi-role, role utama, aktivasi/deaktivasi.
- Audit log.
- Riwayat sesi dan login.
- 2FA.
- Konfigurasi aplikasi, bahasa, tema, lokasi stok, tarif, kategori, dan ambang stok sesuai izin.
- Maintenance mode oleh Super Admin; developer hanya akses teknis terbatas dan diaudit.

## 4.11 Log operasional harian

Kolom: aktivitas, tanggal/waktu, modul, PIC, deskripsi, hasil, kendala, foto/dokumen, status. Dapat ditautkan ke transaksi tetapi tidak menggantikan transaksi resmi.

## 4.12 Pengaduan/tiket

- Kategori dan modul, deskripsi, bukti, ID tiket.
- Status: baru, diproses, menunggu informasi, selesai, ditolak (dengan alasan).
- Penugasan PIC dan riwayat status.
- Nasabah hanya melihat tiket miliknya.
- Petugas melihat sesuai modul/ruang lingkup.
- Admin Operasional/Super Admin sesuai izin.

## 4.13 Pengumuman

- Admin/Super Admin membuat kategori, target semua atau jenis nasabah tertentu, gambar/dokumen, terbit sekarang/terjadwal, masa berlaku, notifikasi, riwayat dan audit.

## 4.14 Help Center

- FAQ kategori, panduan per role, pencarian, gambar/video, tooltip, tutorial langkah demi langkah, tutorial penggunaan pertama, dapat dilewati dan dibuka kembali.
- Admin dapat memperbarui konten.
- Tautkan panduan dengan tiket pengaduan.

## 4.15 Rating dan evaluasi

- Skor 1–5 dan komentar.
- Hanya nasabah yang memiliki riwayat layanan dapat memberi ulasan.
- Kategori layanan, statistik Admin, tindak lanjut, dan audit.

## 4.16 Peta fasilitas

Peta sederhana untuk lokasi fasilitas/pin yang dikelola Admin. Bukan sistem pelacakan rinci mitra/pengumpul.

## 4.17 Arsip digital

- File PDF, Word, Excel, gambar, dan dokumen lain.
- Kategori, nomor/tanggal, deskripsi, relasi ke transaksi/mitra/bantuan/kegiatan.
- Hak akses role dan kepemilikan.
- Riwayat unggah, perubahan, unduh, dan versi dokumen.
- Penyimpanan file terpisah dari database; metadata dan relasi disimpan di MySQL.

## 4.18 Pencarian global

Pencarian lintas modul yang diizinkan, mendukung kata sebagian, kategori/tanggal, autocomplete, riwayat pencarian, favorit filter jika relevan, dan hasil yang mengikuti RBAC.

## 4.19 Notifikasi

Notifikasi terpusat per modul; filter dan riwayat; baca/belum dibaca; tandai satu/semua; prioritas informasi/peringatan/kritis; target role; pengelompokan; preferensi pengguna; deep link; status pengiriman.

Pengecualian:

- Permintaan pencairan saldo: in-app saja untuk Super Admin, Admin Operasional, Petugas Bank Sampah, Bendahara. Nasabah melihat riwayat permintaannya sendiri.
- Notifikasi pesanan e-commerce pada fase website: in-app saja.
- Tombol WhatsApp live chat website publik terpisah dari layanan notifikasi internal.

## 4.20 Pengaturan bahasa dan tema

- Bahasa Indonesia dan Inggris; pilihan tersimpan per akun; arsitektur memungkinkan bahasa tambahan.
- Light/Dark; default Light; pilihan tersimpan per akun.

---

# 5. ATURAN BISNIS DAN ALUR OPERASIONAL

## 5.1 Alur material utama

1. Nasabah/rumah tangga/UMKM/mitra menyerahkan sampah.
2. Petugas Pemilahan mencatat sumber dan berat.
3. Sampah dipilah menurut kategori.
4. Material bernilai masuk stok hasil pemilahan dan/atau proses bank sampah serta membentuk saldo sesuai transaksi yang sah.
5. Organik yang memenuhi kriteria dikirim ke modul maggot dan membentuk kredit nasabah sesuai aturan.
6. Residu dicatat pada modul residu tanpa kredit.
7. B3/khusus dicatat terpisah untuk penanganan yang sesuai.
8. Setiap perpindahan material tercatat sehingga asal, tujuan, berat, dan petugas dapat ditelusuri.

## 5.2 Aturan konversi

- Tarif per jenis material dapat berubah dengan tanggal efektif dan pencatatan versi tarif.
- Kredit organik berdasarkan jenis yang diterima dan berat.
- Perubahan tarif tidak boleh mengubah transaksi lama secara diam-diam.
- Pembulatan dan satuan harus konsisten serta dikonfigurasi secara eksplisit.

## 5.3 Aturan waktu

Semua waktu bisnis menggunakan Asia/Jakarta. Simpan timestamp secara konsisten di database (disarankan UTC untuk timestamp teknis) dan tampilkan menurut zona waktu aplikasi. Tanggal operasional harus mengikuti WIB.

## 5.4 Validasi dan duplikasi

- Validasi format, nilai, jumlah, berat, tanggal, dan field wajib.
- Cegah transaksi ganda akibat double-click, retry, atau request berulang.
- Gunakan idempotency key untuk endpoint transaksi yang memerlukan perlindungan retry.
- ID transaksi otomatis unik dengan pola modul/tahun/nomor urut; pola final dapat ditetapkan pada implementasi tetapi harus konsisten dan tidak pernah dipakai ulang.

## 5.5 Transaksi gagal

Transaksi lintas saldo, stok, dan keuangan harus atomic database transaction. Jika salah satu bagian gagal, seluruh perubahan harus rollback. Sediakan status gagal, log, retry aman, dan rekonsiliasi. Jangan membiarkan saldo berubah sementara stok tidak berubah.

## 5.6 Koreksi dan tutup periode

- Transaksi terkonfirmasi tidak dihapus/ditimpa.
- Koreksi melalui reversal atau adjustment dengan alasan, pembuat, penyetuju bila perlu, dan audit.
- Tutup periode mengunci perubahan normal.
- Pembukaan kembali hanya oleh role berwenang dengan alasan; sejarah asli tetap utuh.

---

# 6. KEUANGAN, SALDO, DAN INTEGRITAS TRANSAKSI

## 6.1 Ledger terpisah

Aplikasi minimal membedakan:

1. Cash ledger: kas masuk/keluar.
2. Resident bank-sampah balance ledger: kewajiban saldo rupiah nasabah.
3. Maggot credit ledger: kredit non-tunai nasabah.
4. Physical stock ledger: pergerakan material/maggot/lele/persediaan.

Ledger dapat saling merujuk melalui transaction group ID, tetapi tidak boleh dicampur menjadi satu saldo.

## 6.2 Contoh perlakuan

- Setoran material bernilai: menambah kewajiban saldo nasabah dan memperbarui stok material sesuai transaksi; bukan otomatis pendapatan kas.
- Pencairan: mengurangi kas dan kewajiban saldo setelah pembayaran selesai.
- Saldo Maggot: bukan uang dan bukan stok fisik.
- Penebusan maggot: mengurangi kredit nasabah dan stok batch fisik.
- Maggot sebagai pakan lele: mengurangi stok maggot dan dicatat sebagai pemakaian bahan pada modul lele.
- Penjualan maggot/lele/material: penerimaan kas dicatat setelah transaksi penjualan sesuai status pembayaran.
- Bantuan barang: menambah stok setelah penerimaan/pemeriksaan, bukan kas masuk.
- Mutasi sisa bantuan: perpindahan alokasi, bukan pemasukan baru.

## 6.3 Approval

Gunakan persetujuan berbasis risiko dan role. Transaksi bernilai/risiko tinggi memerlukan maker-checker. Pembuat tidak dapat menyetujui transaksi sendiri. Ambang nominal dan batas kewenangan perlu dikonfigurasi oleh pengelola, bukan ditanam sebagai angka yang belum disepakati.

---

# 7. MASTER DATABASE DESIGN

> Ini adalah rancangan logis awal. Nama tabel/kolom dapat disesuaikan saat inspeksi teknis, tetapi relasi, invariants, dan pemisahan ledger wajib dipertahankan. Sebelum membuat migration, Claude harus memeriksa repository dan database aktual. Jangan menjalankan migration destruktif tanpa persetujuan eksplisit.

## 7.1 Konvensi database

- MySQL dengan InnoDB.
- Primary key: BIGINT unsigned auto increment atau UUID/ULID sesuai keputusan teknis awal; pilih satu pendekatan konsisten setelah memeriksa kebutuhan API dan repository.
- Tabel menggunakan snake_case, plural untuk tabel.
- `created_at`, `updated_at`; `deleted_at` hanya untuk data yang memang aman soft delete.
- Data transaksi/ledger/audit tidak dihapus secara fisik melalui operasi normal.
- Foreign key dan indeks untuk relasi serta pencarian.
- Nominal uang: DECIMAL, bukan FLOAT/DOUBLE.
- Berat: DECIMAL dengan presisi sesuai kebutuhan timbangan.
- Simpan satuan secara eksplisit.
- Gunakan status enum/string terkontrol atau lookup table; hindari status bebas.
- Catat actor/user ID untuk transaksi penting.
- Unique constraint untuk kode, nomor transaksi, ID anggota, username, email, dan idempotency key yang relevan.

## 7.2 Kelompok tabel dan tabel inti

### A. Identitas, akses, dan sesi

- `users`: akun login; username, email, password_hash, name, phone, status, primary_role_id, locale, theme, email_verified_at, two_factor_enabled, last_login_at.
- `roles`: kode/nama role.
- `permissions`: kode izin, modul, aksi.
- `role_permissions`: relasi many-to-many role dan permission.
- `user_roles`: relasi many-to-many user dan role.
- `sessions` atau tabel sesi aplikasi: sesi aktif dan metadata perangkat.
- `login_histories`: riwayat login/logout, IP, perangkat, status.
- `two_factor_challenges`: challenge OTP, kanal, expiry, consumed_at, attempts.
- `password_reset_tokens`: token reset dengan masa berlaku.
- `user_profiles`: data profil tambahan seperlunya; minimalkan PII.
- `user_consents`: versi kebijakan, persetujuan, waktu, konteks.

Relasi: users M:N roles; roles M:N permissions; users 1:M login histories/sessions; users 1:M consent records.

### B. Nasabah

- `customer_categories`: Rumah Tangga, UMKM, Mitra/Lembaga.
- `customers`: user_id, member_code, category_id, contact/address minimum, status, joined_at.
- `customer_contacts` bila diperlukan untuk beberapa kontak terverifikasi.
- `customer_notes` bila diperlukan dan dibatasi aksesnya.

Relasi: customer belongs to user; customer belongs to category; customer 1:M deposits/requests/ledger entries/tickets/reviews.

### C. Pemilahan dan material

- `waste_categories`: jenis material, klasifikasi, satuan, status.
- `waste_rates`: category_id, rate, effective_from, effective_to, approval/status.
- `waste_intakes`: intake_code, customer_id nullable (sumber non-nasabah diperbolehkan), source_type, source_name, received_at, operator_id, status, notes.
- `waste_intake_items`: intake_id, waste_category_id, gross/net weight, unit, rate snapshot, calculated value, destination_module, status.
- `waste_sorting_batches` bila proses batch perlu dipisahkan dari intake.
- `material_transfers`: source/destination module/location, item/batch, quantity, unit, actor, time, reference.
- `special_waste_records`: jenis khusus/B3, berat, sumber, tujuan penanganan, bukti, status.

Relasi: intake 1:M intake items; category 1:M items/rates; intake items dapat menghasilkan satu atau lebih material movement yang tertaut.

### D. Bank sampah dan saldo nasabah

- `bank_deposits`: deposit_code, customer_id, intake_item_id/reference, amount, status, confirmed_by, confirmed_at.
- `customer_bank_ledger`: customer_id, transaction_id, entry_type (credit/debit/reversal/adjustment), amount, balance_after optional snapshot, reason, actor, timestamp.
- `bank_withdrawal_requests`: request_code, customer_id, amount, status, requested_at, reviewed_by, paid_at, payment_reference.
- `bank_payouts`: pembayaran aktual yang menghubungkan request dan cash transaction.
- `customer_balance_snapshots` opsional untuk performa; ledger tetap sumber kebenaran.

Invariant: saldo dihitung dari ledger atau snapshot tervalidasi; pending request tidak mengurangi saldo; debit final hanya saat pembayaran selesai.

### E. Organik, maggot, dan kredit maggot

- `organic_intakes`: intake_item_id, accepted_weight, conversion_rule_id, credit_amount, status.
- `maggot_conversion_rules`: waste_category_id, credit_per_unit, effective dates, approval/status.
- `customer_maggot_ledger`: customer_id, transaction_id, entry_type, credit_amount/units, reason, actor, timestamp.
- `maggot_batches`: batch_code, source, started_at, harvested_at, current_status, location_id.
- `maggot_batch_movements`: batch_id, movement_type, quantity, unit, source/destination, reference_type/id, actor, timestamp.
- `maggot_products`: product type (fresh/dried/processed), unit, active.
- `maggot_harvests`: batch_id, product_id, quantity, harvested_at, operator_id.
- `maggot_redemptions`: redemption_code, customer_id, product_id, quantity, credit_used, status, fulfilled_at.
- `maggot_sales`: product/batch, quantity, price snapshot, payment reference.
- `maggot_feed_usages`: batch_id, pond_id, quantity, usage date, operator_id.
- `maggot_losses`: batch_id, quantity, reason, evidence.

Invariant: customer credit ledger terpisah dari batch stock ledger; redemption menurunkan keduanya secara atomik; minimum redemption 50 gram; tidak ada stok negatif.

### F. Budidaya lele

- `fish_ponds`: pond_code, name, capacity, location_id, status.
- `fish_stockings`: pond_id, stocking_date, seed_source, initial_count, size/weight optional, operator_id.
- `fish_feed_usages`: pond_id, feed item/batch, quantity, date, actor.
- `fish_observations`: pond_id, date, estimated_population, average_weight, notes.
- `fish_mortalities`: pond_id, date, count/estimated_count, reason, evidence.
- `fish_harvests`: pond_id, date, quantity, weight, operator_id.
- `fish_sales`: harvest_id, buyer, quantity, price snapshot, payment reference.

Invariant: jumlah populasi dapat ditandai estimasi; kematian/panen memperbarui estimasi stok dengan riwayat, bukan overwrite tanpa jejak.

### G. Residu

- `residual_records`: record_code, source intake item, category, weight, received_at, handling_method, location_id, operator_id, status, evidence.
- `residual_disposals`: record_id, disposal_date, destination/provider, quantity, documents, approval/status.

### H. Inventaris, persediaan, lokasi, dan pengadaan

- `inventory_categories`: INV/OPS/MAG/LEL/SAM dan konfigurasi.
- `inventory_items`: item_code, category_id, name, unit, description, min_stock, active.
- `inventory_locations`: location_code, name, description, status.
- `inventory_stocks`: item_id, location_id, batch_id nullable, quantity, reserved_quantity.
- `inventory_movements`: item_id, batch_id, movement_type, quantity, source_location_id, destination_location_id, reference_type/id, reason, actor, timestamp.
- `inventory_assets`: item_id, asset_tag, condition, status.
- `asset_loans`: asset_id, borrower_user_id, qty, checkout_at, expected_return_at, returned_at, condition_before, condition_after, status.
- `stocktakes`: stocktake_code, scope, scheduled_at, performed_at, status, assigned_to.
- `stocktake_lines`: stocktake_id, item_id/batch_id/location_id, system_qty, physical_qty, difference, reason, evidence, correction_status.
- `purchase_requests`: request_code, requester_id, module, requested_at, status, budget_review.
- `purchase_request_items`: request_id, item_id, quantity, estimated_price.
- `purchase_approvals`: request_id, approver_id, decision, reason, decided_at.
- `purchases`: purchase_code, request_id, vendor, purchased_at, total, status, evidence.
- `purchase_receipts`: purchase_id, received_by, received_at, status, evidence.
- `purchase_receipt_items`: receipt_id, item_id, quantity_received, location_id, batch details.

Invariant: approval bukan penerimaan barang; stok bertambah setelah receipt confirmed. Transfer lokasi tidak mengubah total. Loan bukan kehilangan. Physical count tidak otomatis mengubah stock.

### I. Keuangan dan transaksi

- `transactions`: transaction_code, module, transaction_type, status, occurred_at, created_by, idempotency_key, reference_type/id, description.
- `transaction_groups`: penghubung satu aktivitas lintas ledger.
- `cash_accounts`: rekening/kas dan status.
- `cash_ledger_entries`: transaction_id, account_id, direction, amount, category, partner_id nullable, module, description, actor.
- `financial_categories`: kategori pemasukan/pengeluaran.
- `budgets`: periode, module, category, amount, status.
- `budget_allocations`: source fund/partner, module, allocated_amount, used_amount, remaining_amount.
- `fund_sources`: source type, partner, restriction terms, received date, evidence.
- `fund_transfers`: from allocation, to allocation, amount, approval, agreement reference, audit.
- `period_closings`: period, closed_by, closed_at, reopened_by, reason, status.
- `transaction_approvals`: transaction_id, approver, decision, reason, timestamp.
- `transaction_reversals`: original transaction, reversal transaction, reason, actor, approval.

Invariant: cash ledger tidak sama dengan saldo nasabah; grant transfer bukan revenue; transaksi final tidak dihapus.

### J. Kemitraan dan bantuan

- `partners`: partner_code, name, type, contact, PIC, address, status.
- `partnerships`: partner_id, module, support_type, agreement, start/end, status.
- `partner_supports`: partnership_id, support_type, amount/value estimate, cash_or_goods_or_service, received_at, purpose, evidence.
- `partner_goods_receipts`: support_id, item_id, quantity, condition, inventory_receipt_id.
- `partner_fund_usages`: support_id/fund allocation, transaction_id, amount, purpose.
- `partner_reports`: partner_id, period, report, evidence, status.

### K. Arsip, dokumen, dan file

- `document_categories`
- `documents`: document_code, category_id, title, document_date, description, storage_key, mime_type, size, checksum, uploaded_by, current_version_id, access_scope.
- `document_versions`: document_id, version_number, storage_key, checksum, uploaded_by, change_note, created_at.
- `document_links`: document_id, related_type, related_id.
- `document_access_logs`: document_id, user_id, action, timestamp, IP/device.

File disimpan di object/cloud storage terpisah; database menyimpan metadata, storage key, versi, dan relasi.

### L. Operasional, tiket, pengumuman, dan evaluasi

- `operational_logs`: activity_code, module, activity_at, PIC, description, result, issues, status, created_by.
- `operational_log_attachments`
- `tickets`: ticket_code, customer_id nullable, category, module, subject, description, status, assigned_to, resolution.
- `ticket_messages`: ticket_id, sender_id, message, created_at.
- `ticket_attachments`
- `ticket_status_histories`
- `announcement_categories`
- `announcements`: title, body, target_scope, publish_at, expires_at, status, created_by.
- `announcement_attachments`
- `announcement_reads`
- `service_reviews`: customer_id, service_category, rating, comment, status, related_transaction_id, moderated_by.
- `facility_locations`: name, latitude, longitude, description, active.

### M. Notifikasi, konfigurasi, audit, dan sistem

- `notifications` (atau Laravel notifications dengan metadata kategori/prioritas)
- `notification_preferences`
- `notification_delivery_logs`
- `audit_logs`: actor_id, actor_role_snapshot, action, module, entity_type/id, before_data, after_data, reason, IP, device, created_at.
- `system_settings`: key/value terkontrol, tipe, scope, updated_by.
- `system_maintenance_events`
- `backup_records`: type, storage location/reference, started_at, completed_at, status, size, checksum, initiated_by.
- `system_error_logs` atau integrasi logging terstruktur.
- `api_tokens`/personal access tokens sesuai strategi autentikasi API.

## 7.3 Relasi inti (ringkasan ERD tekstual)

- User 1—M Customer profile (opsional sesuai akun); User M—N Role; Role M—N Permission.
- Customer 1—M Waste Intake; Waste Intake 1—M Intake Items.
- Waste Category 1—M Intake Items dan Waste Rates.
- Intake Item 0..1—1 Bank Deposit atau Organic Intake atau Residual Record, sesuai klasifikasi; B3 menuju Special Waste Record.
- Customer 1—M Bank Ledger Entries dan Maggot Ledger Entries.
- Transaction 1—M Ledger Entries (cash/bank/maggot/stock melalui reference/transaction group).
- Maggot Batch 1—M Batch Movements; Harvest menghasilkan produk/stock.
- Customer 1—M Maggot Redemptions; redemption merujuk batch/produk dan transaction.
- Fish Pond 1—M Stockings, Feed Usages, Observations, Mortalities, Harvests.
- Inventory Item 1—M Inventory Stocks dan Movements; Location 1—M Stocks.
- Purchase Request 1—M Items dan Approvals; Purchase 1—M Receipts; Receipt 1—M Receipt Items.
- Partner 1—M Partnerships; Partnership 1—M Supports.
- Document 1—M Versions; Document M—N related entities via Document Links.
- Ticket 1—M Messages, Attachments, Status Histories.
- Announcement 1—M Attachments/Reads.
- Audit Log mencatat aktor dan entitas lintas modul.

## 7.4 Catatan implementasi database

Rancangan ini adalah domain model, bukan perintah membuat semua tabel sekaligus. Implementasi dilakukan per fase. Claude wajib:

1. Memeriksa schema/migrations yang sudah ada.
2. Membuat ERD aktual sebelum migration besar.
3. Menentukan strategi ID yang konsisten.
4. Menentukan decimal precision dan unit standar.
5. Menambahkan unique constraints, foreign keys, indexes, dan transaction boundaries.
6. Menyiapkan seed data role/permission secara idempotent.
7. Menyimpan migration secara berurutan dan tidak mengubah migration produksi yang sudah berjalan tanpa prosedur aman.
8. Tidak menjalankan `migrate:fresh`, `db:wipe`, `DROP`, atau reset database tanpa persetujuan eksplisit dan backup.

---

# 8. MASTER SYSTEM ARCHITECTURE

## 8.1 Gambaran komponen

**Flutter Android / Web Blade / PWA**  
↓ HTTPS  
**Laravel Application**

- Authentication & RBAC
- API layer
- Web controllers
- Domain services
- Module services
- Validation
- Transaction coordinator
- Audit & notifications
  ↓  
  **MySQL** — users, operations, ledgers, inventory, logs, metadata  
  **Object/Cloud Storage** — documents, photos, attachments, backups  
  **Queue/ Scheduler** — notifications, backup, reports, housekeeping  
  **External services** — email, WhatsApp provider (optional), maps, payment gateway only for future public website phase.

## 8.2 Layering

- Presentation: Blade/Tailwind/Alpine, Flutter.
- Interface: web routes and versioned API.
- Application: use cases/orchestration.
- Domain: rules for waste, bank, maggot, fish, finance, inventory.
- Infrastructure: MySQL, storage, email, queues, logging.
- Authorization: policies/gates and role permissions.
  Business logic must not be duplicated in Flutter and Blade. Backend Laravel is authoritative.

## 8.3 Laravel modular monolith

Logical module boundaries:

- IdentityAccess
- Customer
- WasteSorting
- BankWaste
- OrganicMaggot
- FishFarming
- Residual
- Finance
- Partnership
- Inventory
- Documents
- OperationsSupport
- Notifications
- Reporting
- SystemAdministration

Each module owns its services, requests/validation, policies, models, routes/controllers, events/listeners as appropriate. Avoid circular dependencies. Cross-module operations go through explicit application services/events.

## 8.4 API principles

- Version prefix such as `/api/v1`.
- Authentication via secure token/session strategy selected after inspecting Laravel version and project needs.
- Validate server-side.
- Use consistent response envelope and HTTP status codes.
- Pagination/filter/sort for lists.
- Rate limit login, OTP, search and sensitive endpoints.
- Enforce RBAC and record ownership on every endpoint.
- Idempotency for transaction creation/retry.
- Never expose internal stack traces or secrets.
- API documentation maintained within this specification/progress records or generated output if later agreed; do not create extra master files.

## 8.5 Frontend architecture

Web:

- Laravel Blade with reusable layouts/components.
- Tailwind CSS and Alpine.js.
- Responsive layouts and role-aware navigation.
- PWA manifest/service worker; cache static shell/assets only. Do not cache sensitive pages or permit offline transactions.
  Flutter:
- Separate presentation, state management, API client, models, routing, secure token storage, localization.
- Flutter calls Laravel API; no direct DB access.
- Handle expired session, errors, upload progress, retries safely.
- App and API versions tracked.
  PWA:
- Installable, HTTPS, icons/splash, supported push notifications.
- Online-only transaction model.

## 8.6 Storage and files

- MySQL stores metadata, not large file binaries.
- Store files in separate cloud/object storage.
- Laravel authorizes uploads/downloads and issues short-lived temporary URLs for sensitive files.
- Photos compressed with readable quality.
- PDF/Word/Excel kept original.
- Video size/duration limits configurable by Super Admin.
- Validate MIME type, extension, file size, checksum, and access.
- Upload progress and clear failure/retry feedback.
- Separate storage buckets/paths per environment.

## 8.7 Environments and deployment

- Development, Staging, Production.
- Separate database and file storage per environment.
- Staging uses synthetic/test data, never production PII by default.
- Production secrets in environment/secret manager; never commit `.env`.
- HTTPS mandatory.
- Before major deployment: backup, staging validation, downtime notice if needed, deploy, smoke check, rollback plan.
- Database migration rollback must not silently destroy user data.
- Provider, hosting, storage vendor, domain, budget and sizing remain TBD until researched/selected.

## 8.8 Monitoring and reliability

Monitor:

- server/database/cloud storage health
- CPU/RAM/disk
- API response times and errors
- failed transactions and reconciliation
- backup success/failure
- suspicious login and unusual activity
- traffic spikes
- low/zero stock and pending approvals
- queue failures
  Alert Super Admin. Keep incident/recovery history. Error messages for users must be understandable; technical detail only in protected logs.

---

# 9. UI/UX DAN DESIGN SYSTEM

## 9.1 Visual identity

Kembangkan identitas visual dari Sistem Absensi KKN yang sudah dibuat, bukan menyalin aplikasi secara mentah:

- latar cream/off-white
- olive green sebagai warna utama
- cokelat tua/charcoal untuk teks
- heading serif dan body sans-serif
- tombol olive rounded
- gaya hangat, minimal, elegan, profesional
- konsistensi antarweb/PWA/Flutter

## 9.2 Navigasi dan layout

- Sidebar collapsible pada desktop.
- Topbar berisi search, notifikasi, bahasa, tema, profil.
- Mobile menggunakan drawer.
- Menu mengikuti role dan role tambahan.
- Dashboard role-based, layout tetap.
- Desktop: tabel dengan search/filter/sort/pagination/status/action/export.
- Mobile: tampilan kartu; pengguna dapat beralih jika masuk akal.

## 9.3 Form

- Hybrid: form sederhana satu halaman; kompleks multi-step.
- Validasi inline dan server-side.
- Tandai wajib/opsional.
- Simpan sementara jika form kompleks memerlukannya.
- Review sebelum submit untuk transaksi penting.
- Pesan error jelas dan cegah duplikasi submit.

## 9.4 Konfirmasi

- Simpan biasa: validasi tanpa dialog berlebihan.
- Edit penting: konfirmasi.
- Hapus: konfirmasi dan cek relasi.
- Approval: tampilkan ringkasan transaksi.
- Aksi risiko tinggi: konfirmasi ekstra dan alasan.
- Semua aksi penting tercatat audit.

## 9.5 Feedback dan aksesibilitas

- Status sukses/gagal/peringatan.
- Loading/progress dan upload progress.
- Empty state, skeleton loading, koneksi terputus, retry.
- Cegah klik/submission berulang.
- Kontras dan ukuran kontrol ramah perangkat.
- Bahasa Indonesia/Inggris; Light/Dark.

---

# 10. KEAMANAN, PRIVASI, AUDIT, DAN BACKUP

## 10.1 Privasi

- Sediakan kebijakan privasi, tujuan penggunaan, dan persetujuan yang relevan.
- Kumpulkan data minimum yang dibutuhkan.
- Pengguna dapat memperbarui profil dan mengajukan koreksi data.
- Batasi akses sesuai role dan kepemilikan.
- Jangan menampilkan data nasabah ke pengguna lain.
- Jangan memasukkan data pribadi/secrets ke log yang tidak perlu.

## 10.2 Keamanan

- HTTPS.
- Password hashing.
- CSRF protection untuk web.
- Secure API authentication.
- Rate limiting.
- Validasi input dan output encoding.
- Proteksi upload.
- Authorization server-side untuk setiap operasi.
- Session timeout dan 2FA.
- Enkripsi data sensitif saat transit dan penyimpanan bila sesuai.
- Secrets tidak berada di repository.
- Jangan tampilkan stack trace kepada user umum.

## 10.3 Audit Log

Catat aksi penting:

- aktor dan snapshot role
- aksi/modul/entitas
- data sebelum/sesudah bila relevan
- alasan koreksi/approval
- timestamp
- IP/perangkat
  Audit log tidak dapat diedit/dihapus melalui aplikasi. Super Admin melihat global; role lain hanya sesuai izin. Pencarian/kunjungan rutin tidak perlu dicatat secara berlebihan.

## 10.4 Backup dan restore

- Backup database harian otomatis.
- Backup mingguan dan bulanan.
- File cloud dibackup terpisah/offsite.
- Backup manual oleh Super Admin.
- Enkripsi backup.
- Catat status, ukuran, checksum, waktu, lokasi, pelaksana.
- Retensi: harian 7 hari, mingguan 4 minggu, bulanan 12 bulan.
- Backup sebelum perubahan besar dipertahankan.
- Peringatan jika backup gagal atau kapasitas hampir penuh.
- Restore: Super Admin memilih backup, melihat detail, konfirmasi bertahap; backup kondisi saat ini terlebih dahulu jika memungkinkan; audit; backup tidak valid ditolak.
- Lakukan uji restore berkala pada lingkungan terpisah.

## 10.5 Maintenance dan developer access

- Super Admin dapat mengaktifkan maintenance dari dashboard.
- Maintenance menampilkan alasan dan perkiraan waktu.
- Super Admin memiliki jalur akses khusus yang aman.
- Developer memiliki akses teknis terbatas, tidak boleh menggunakan akun pengguna untuk menyamar, dan seluruh akses sensitif diaudit.

---

# 11. INTEGRASI EKSTERNAL

Rilis awal/opsional:

- Email untuk verifikasi dan reset password.
- WhatsApp Business Platform/provider untuk notifikasi umum bila anggaran dan provider siap; in-app tetap kanal utama.
- Google Maps untuk peta fasilitas sederhana.
- Cloud object storage dan backup offsite.
- PDF/Excel/CSV export dalam aplikasi.

Belum ada API mitra eksternal pada rilis awal. Payment gateway hanya untuk donasi/e-commerce website publik pada fase berikutnya, bukan untuk payout internal nasabah. Provider dan biaya harus diteliti sebelum dipilih.

---

# 12. PELAPORAN DAN ANALITIK

Kategori laporan:

- pemilahan
- bank sampah
- organik/maggot
- budidaya lele
- residu
- keuangan terpusat
- kemitraan/bantuan
- inventaris/stok
- audit log sesuai izin

Periode: harian, mingguan, bulanan, tahunan, custom. Ekspor PDF/Excel/CSV. PDF memuat nama KARAKSA WASTE, Kelompok KKN 30 UNTARA, judul, periode, tabel/grafik, tanggal pembuatan, pembuat. Filter ekspor harus mengikuti filter tampilan dan hak akses. Laporan dana dipisahkan menurut modul dan mitra. Jangan tampilkan data internal sensitif ke publik.

---

# 13. WEBSITE PUBLIK — FASE LANJUTAN SETELAH APLIKASI

Website publik dibuat setelah aplikasi operasional selesai dan stabil. Usulan domain: `karaksawaste.id`; aplikasi: `app.karaksawaste.id` (ketersediaan domain belum diverifikasi). Website terpisah sebagai frontend publik, menggunakan backend/CMS yang terintegrasi secara aman dengan aplikasi.

## 13.1 CMS dan konten

- halaman, artikel/berita, galeri, banner, mitra, program, SEO
- jadwal publikasi, preview, versi, audit
- Admin Website dan Super Admin sebagai multiadmin
- CMS terhubung ke pengelolaan admin aplikasi dengan batas akses.

## 13.2 Fitur publik yang direncanakan

- Pendaftaran mitra: formulir.
- Permintaan penjemputan: formulir.
- Dashboard transparansi publik: statistik publik terbatas, bukan data operasional rinci.
- Laporan publik: ringkasan publik, bukan seluruh PDF internal.
- Rekrutmen relawan: kontak manual.
- Testimoni, FAQ, peta fasilitas sederhana.
- Newsletter.
- SEO.
- Live chat: tombol WhatsApp saja.
- Donasi online: integrasi payment gateway.
- Sponsorship: halaman informasi dan formulir mitra.
- Form donasi barang; stok hanya bertambah setelah barang diterima dan diperiksa.

## 13.3 E-commerce publik

Produk potensial:

- maggot segar/kering/olahan
- lele
- kompos/produk organik
- material hasil pemilahan yang layak dijual

Fitur:

- katalog, keranjang, checkout, akun pembeli, alamat, pengiriman/pickup, pembayaran, pesanan, refund/retur, ulasan, invoice PDF, struk penjualan langsung, laporan penjualan.
- Harga hanya dapat diubah Super Admin; perubahan harga memiliki histori.
- Admin Website mengelola konten/katalog sesuai izin; operator modul mengubah ketersediaan; Bendahara mengelola pembayaran/receipt.
- Stok e-commerce terintegrasi dengan stok operasional. Checkout menahan stok sementara; pesanan dibayar mengurangi stok; gagal/timeout melepas reservasi. Hindari overselling.
- Penjualan tempo/kredit tidak tersedia pada rilis awal website; pembayaran sebelum penyerahan/pengiriman.
- Pengiriman internal/pickup atau logistik eksternal; aturan khusus produk hidup/segar.
- Refund/retur perlu review. Stok dikembalikan hanya jika belum dikirim atau sudah kembali dan diperiksa.
- Pesanan memicu notifikasi in-app saja; pelanggan melihat status dari akun.
- Diskon sederhana persen/nominal, per produk/semua produk, tanggal mulai/akhir; tanpa diskon ongkir.
- Wholesale: harga bertingkat, minimum pembelian, penawaran khusus, persetujuan, invoice, histori.
- Subscription: permintaan berulang mingguan/dua mingguan/bulanan; admin menyetujui dan memeriksa stok tiap periode; pembayaran per pesanan, tanpa auto-billing atau jaminan stok.
- Pre-order: admin membuka kuota/tanggal/deadline, tanpa pembayaran di muka, admin konfirmasi.
- Back-in-stock alert dalam akun.
- Pesanan khusus mitra/lembaga.
- Ulasan hanya untuk pembeli dengan pesanan selesai; satu ulasan per produk/pesanan; moderasi.
- Pajak otomatis, loyalty, wishlist, product comparison, dan POS shift management tidak termasuk rencana awal.
- Estimasi ketersediaan dikelola operator dan diberi label “Perkiraan, dapat berubah”.
- Biaya produksi sederhana per modul; tidak ada kalkulasi HPP otomatis pada tahap awal.

---

# 14. MASTER DEVELOPMENT ROADMAP

## Prinsip pengerjaan

Selesaikan modul secara bertahap dan efisien. Selama pengembangan lakukan pemeriksaan ringan pada fungsi yang sedang dibuat; hindari pengujian menyeluruh berulang setiap modul. Pengujian komprehensif dilakukan dalam satu fase final sebelum penggunaan publik. Namun pemeriksaan dasar dan penanganan error penghambat tidak boleh dilewati.

### Fase 0 — Persiapan dan audit repository

- Pastikan folder/repository yang benar.
- Periksa stack dan versi aktual.
- Periksa struktur folder, dependency, konfigurasi, database, Git status.
- Buat backup/snapshot aman.
- Tetapkan environment development.
- Buat baseline arsitektur dan ERD.
  **Exit:** project baseline tervalidasi dan tidak ada asumsi yang bertentangan dengan kondisi aktual.

### Fase 1 — Foundation

- Laravel foundation dan konfigurasi.
- MySQL connection.
- Authentication.
- RBAC/multi-role/primary role.
- User management.
- Audit log.
- API foundation/versioning.
- Global layout, localization, theme.
- Error handling/logging.
  **Exit:** login, akses role, API dasar, audit, dan layout inti berjalan.

### Fase 2 — Master data dan intake/pemilahan

- Nasabah/kategori/ID anggota.
- Waste categories/rates.
- Intake dan item.
- Weighing/sorting.
- Material routing dan special waste.
  **Exit:** satu intake dapat dicatat dan diarahkan ke modul tujuan tanpa input ulang.

### Fase 3 — Bank Sampah dan ledger nasabah

- Deposit.
- Bank ledger.
- Withdrawal request dan approval/payout.
- Riwayat nasabah.
  **Exit:** saldo, permintaan, persetujuan, dan pembayaran konsisten.

### Fase 4 — Organik dan maggot

- Organic intake/conversion.
- Maggot credit ledger.
- Batch, harvest, stock movement.
- Redemption, sale, feed usage, loss.
  **Exit:** kredit dan stok fisik terpisah serta transaksi terhubung.

### Fase 5 — Lele dan residu

- Pond/stocking/feed/growth/mortality/harvest/sales.
- Residual tracking dan disposal.
  **Exit:** stok kolam dan residu dapat ditelusuri.

### Fase 6 — Keuangan dan kemitraan

- Cash ledger dan transaction hub.
- Fund sources, budgets, allocations, partner supports.
- Approval, period closing, reversal/adjustment.
  **Exit:** kas, kewajiban nasabah, kredit maggot, stok, dan dana mitra dapat direkonsiliasi.

### Fase 7 — Inventaris dan pengadaan

- Inventory categories/items/locations.
- Movement, minimum stock, opname, asset loans.
- Purchase request/approval/receipt.
  **Exit:** pergerakan stok dan pengadaan memiliki jejak lengkap.

### Fase 8 — Fitur pendukung

- Digital archive.
- Operational logs.
- Tickets.
- Announcements.
- Help Center/onboarding.
- Reviews/evaluation.
- Facility map.
- Notifications/global search.
  **Exit:** fitur pendukung terhubung RBAC dan audit.

### Fase 9 — Dashboard, laporan, dan penyempurnaan web

- Dashboard tiap role.
- Reports and exports.
- Responsive web.
- PWA installability.
  **Exit:** seluruh alur utama dapat dioperasikan melalui web/PWA.

### Fase 10 — Flutter Android

- Flutter project structure.
- Authentication/API.
- Role-based screens.
- Core workflows.
- File upload, notifications, session handling.
- Build APK.
  **Exit:** APK terhubung backend yang sama dan alur inti berfungsi.

### Fase 11 — Final validation

Satu putaran validasi menyeluruh:

- Unit tests
- Feature tests
- API tests
- Integration tests
- End-to-end workflows
- Security/authorization
- Performance dasar
- Responsive/browser
- PWA installability
- Flutter APK/device
- Backup/restore
- UAT bersama calon operator/nasabah
- Regression

Prioritas kritis: perhitungan saldo, transaksi atomik, stok, payout, approval, akses role, file permissions, backup/restore, dan rekonsiliasi. Perbaiki blocker yang ditemukan; jangan rilis sebelum isu kritis ditutup.

### Fase 12 — Deployment dan handover

- Pilih hosting/storage/domain berdasarkan riset aktual dan anggaran.
- Siapkan production secrets.
- HTTPS.
- Database dan storage backup.
- Deploy staging lalu production.
- Smoke check, monitoring, dokumentasi operasional, pelatihan role.
- Serah terima dan prosedur recovery.
  **Exit:** aplikasi online, dapat dipantau, dan admin memahami operasi/backup.

### Fase 13 — Website publik

Baru dimulai setelah aplikasi operasional stabil dan diterima. Implementasikan CMS, website informasi, donasi, dan e-commerce sesuai bagian 13.

---

# 15. KRITERIA PENERIMAAN DAN DEFINISI SELESAI

Satu modul dianggap siap berpindah ke modul berikutnya bila:

- fitur inti modul sudah dibuat,
- database tersambung,
- alur inti dapat dijalankan,
- tidak ada error penghambat yang diketahui,
- otorisasi dasar diterapkan,
- progres dan bukti dicatat.

Ini bukan berarti modul sudah lolos pengujian final. Status harus dibedakan:

- Direncanakan
- Sedang dikerjakan
- Dibuat
- Diuji
- Terverifikasi/berhasil
- Ditunda
- Terhambat

Aplikasi siap rilis hanya jika final validation, UAT, keamanan, backup/restore, dan alur kritis telah memenuhi kriteria.

---

# 16. KEPUTUSAN YANG TELAH DITETAPKAN DAN HAL YANG MASIH TBD

## 16.1 Keputusan tetap

- Maksimal dua file master.
- App operasional dibangun sebelum website publik.
- Laravel + Flutter + MySQL + PWA.
- Laravel Modular Monolith, satu backend dan database.
- Online-only pada rilis pertama.
- Bahasa Indonesia/Inggris, preferensi per akun.
- Role-based dashboard dan RBAC berbasis role, multi-role diizinkan.
- Pemilahan sebagai titik intake pusat.
- Saldo bank sampah rupiah, saldo maggot non-tunai, dan stok fisik terpisah.
- Minimum payout Rp5.000.
- Minimum penebusan maggot 50 gram.
- Tidak ada saldo kedaluwarsa yang ditetapkan.
- Payout pending tidak mengurangi saldo.
- Payout mengurangi saldo setelah pembayaran selesai.
- Transaksi terkonfirmasi dikoreksi via reversal/adjustment.
- Maker-checker untuk tindakan berisiko tinggi.
- Atomic transaction, idempotency, dan larangan saldo/stok negatif.
- Dana bantuan terikat; transfer sisa hanya jika perjanjian mengizinkan dan disetujui.
- Backup harian 7 hari, mingguan 4 minggu, bulanan 12 bulan.
- Pengujian komprehensif pada fase final; pemeriksaan ringan selama development.
- Session continuity wajib: update kedua master file sebelum konteks/sesi hampir habis dan lanjutkan di sesi baru.

## 16.2 Hal TBD — jangan ditebak

- Tarif aktual per jenis sampah dan aturan pembulatan.
- Rasio konversi organik menjadi kredit maggot.
- Apakah penebusan maggot dapat dibayar dengan Saldo Maggot saja atau metode lain.
- Nominal ambang approval dan batas kewenangan.
- Strategi final primary key (BIGINT/UUID/ULID) setelah inspeksi.
- Provider hosting, cloud storage, email, WhatsApp, maps, dan biaya.
- Barcode/QR format.
- Detail presisi desimal berat/satuan berdasarkan alat dan praktik lapangan.
- Ketersediaan dan penggunaan domain.
- Detail kebijakan retensi data selain backup.
- Persyaratan legal/lingkungan untuk pengolahan residu dan tungku.
- Ambang kapasitas/kuota dan ukuran upload.
- Pilihan state management Flutter dan paket teknis setelah audit stack.
- Detail acceptance thresholds performa berdasarkan target hosting/perangkat.

Keputusan yang sudah jelas tidak boleh ditanyakan ulang. Pertanyaan baru hanya diajukan jika benar-benar menghambat implementasi atau menyangkut risiko/keputusan yang tidak dapat dibuat dengan default aman.

---

# 17. CATATAN PROGRES DAN SESSION HANDOVER

## 17.1 Status awal dokumen

- Requirements gathering: baseline dirangkum dari keputusan yang sudah disepakati.
- Coding: belum dimulai/harus diverifikasi dari repository saat sesi development pertama.
- Database migrations: belum diverifikasi; Claude harus inspeksi repository.
- Deployment: belum dimulai.
- Website publik: fase masa depan.

## 17.2 Format checkpoint yang wajib diperbarui

Pada setiap checkpoint, catat:

- Tanggal dan sesi.
- Fase dan modul aktif.
- Status keseluruhan.
- Selesai dan bukti.
- Sedang dikerjakan.
- Belum dikerjakan/tertunda.
- File dibuat/diubah beserta ringkasan.
- Migration/schema/database status.
- Dependency/configuration changes.
- Error dan penyelesaian.
- Perintah yang sudah dijalankan dan hasil relevan.
- Tes yang benar-benar dilakukan dan hasilnya.
- Risiko/keputusan terbuka.
- Backup/Git status bila relevan.
- Satu langkah berikutnya yang sangat spesifik.
- Instruksi untuk sesi Claude berikutnya.

## 17.3 Aturan sinkronisasi

Kedua file ini adalah satu-satunya master files:

1. `MASTER_SPECIFICATION_KARAKSA_WASTE.md`
2. `MASTER_PROMPT_KARAKSA_WASTE.md`

Spesifikasi menyimpan kebutuhan, keputusan, rancangan, roadmap, dan checkpoint proyek. Prompt menyimpan instruksi kerja Claude, prosedur handover, dan ringkasan pointer progres terbaru. Jangan membuat master/checkpoint/session file ketiga.

## 17.4 Protokol sebelum sesi berakhir

Claude harus proaktif memantau sisa konteks. Jangan menunggu sampai percakapan terputus. Ketika konteks mulai mendekati batas atau ada indikasi sesi akan berakhir:

1. Hentikan memulai fitur besar baru.
2. Simpan kondisi kerja yang aman.
3. Perbarui kedua file master di workspace/repository.
4. Catat file aktual, status database, error, bukti, dan next step.
5. Pastikan kedua file konsisten.
6. Berikan pengguna instruksi untuk mengunduh/menyimpan versi terbaru jika file tidak tersimpan otomatis.
7. Tulis handover prompt yang siap ditempel ke sesi baru.
8. Jangan mengklaim file diperbarui jika belum benar-benar ditulis/disimpan.

## 17.5 Protokol sesi baru

Pada awal sesi baru:

1. Baca kedua file terbaru secara menyeluruh, terutama checkpoint terakhir.
2. Periksa repository/working tree aktual dan branch.
3. Periksa file yang disebut di checkpoint.
4. Periksa migration/database status tanpa melakukan perubahan destruktif.
5. Cocokkan catatan dengan kode dan bukti aktual.
6. Jika ada konflik, kode aktual dan bukti runtime menjadi sumber kebenaran implementasi; spesifikasi menjadi sumber kebenaran kebutuhan.
7. Nyatakan ringkas posisi terakhir dan satu langkah berikutnya.
8. Lanjutkan dari sana; jangan mengulang pekerjaan terverifikasi.
9. Jika master files tidak tersedia, minta pengguna mengunggahnya; jangan mengarang progres.

## 17.6 Handover prompt dasar

> Kita melanjutkan KARAKSA WASTE dari sesi Claude sebelumnya. Baca seluruh `MASTER_SPECIFICATION_KARAKSA_WASTE.md` dan `MASTER_PROMPT_KARAKSA_WASTE.md`. Jangan mulai dari nol. Periksa repository, branch, working tree, file yang disebut dalam checkpoint, konfigurasi, dan status migration/database secara aman. Cocokkan checkpoint dengan kode aktual dan bukti. Jangan mengulang pekerjaan yang sudah selesai dan terverifikasi. Jika dokumentasi berbeda dengan kode, identifikasi perbedaannya sebelum mengubah apa pun. Lanjutkan tepat dari next step yang tercatat, satu langkah utama pada satu waktu. Sebelum konteks sesi mendekati batas, perbarui kedua file master dan siapkan handover berikutnya.

---

## 17.7 Checkpoint — 12 November 2026, ±14:25 WIB (Sesi 1)

- Fase: 1 — Foundation (sedang dikerjakan). Fase 0 selesai dan Terverifikasi.
- Modul aktif: IdentityAccess dan SystemAdministration (audit).
- Status keseluruhan: Autentikasi dasar, role, dan audit log berjalan dan Terverifikasi. Belum ada izin (permission) per role, manajemen pengguna, 2FA, timeout sesi, ganti password, layout aplikasi, API, dan lokalisasi.
- Selesai dan bukti:
    - Proyek `C:\laragon\www\karaksa-waste`: Laravel 13.42.0, PHP 8.5.8, MySQL 8.0.30, Node 22.23.1 — Terverifikasi.
    - Database `karaksa_waste` (utf8mb4_unicode_ci), `.env` terhubung — Terverifikasi (`db:show`).
    - Migrasi Ran: tiga bawaan Laravel; `create_roles_and_permissions_tables`; `add_identity_columns_to_users_table`; `create_audit_logs_table` — Terverifikasi (`migrate` DONE; migrate:status penuh terakhir diperiksa saat tiga migrasi bawaan).
    - 10 role diseed idempotent (`RoleSeeder`), 2FA wajib dan timeout (15/30 menit) sesuai Spesifikasi 3.5/3.6 — Terverifikasi (query `roles`).
    - Akun Super Admin pertama: username `racl`, role `super_admin`, status active — Terverifikasi (tinker). Dibuat lewat `php artisan karaksa:create-super-admin` (password diketik interaktif, tidak disimpan).
    - Login/logout/dashboard sementara berfungsi di browser — Terverifikasi (screenshot dashboard dan pesan error login salah).
    - Audit log: `auth.login_failed`, `auth.login`, `auth.logout` tercatat — Terverifikasi (query `audit_logs`, 3 baris).
- Sedang dikerjakan: Fase 1 (lihat daftar di bawah).
- Belum dikerjakan (sisa Fase 1): zona waktu Asia/Jakarta; Tailwind+Alpine dan layout aplikasi (sidebar collapsible, topbar, drawer mobile, tema, bahasa ID/EN); permission per role dan seed permission; Gate/Policy; manajemen pengguna; 2FA (wajib untuk Super Admin, Admin Operasional, Bendahara); timeout sesi dan peringatan; ganti password saat login pertama dan reset password; daftar sesi aktif; API v1 dasar; penanganan error dan logging.
- Ditunda/terhambat: Flutter (Fase 10) belum dicek. Rate limit login (5 percobaan/menit) dikodekan tetapi belum diuji.
- File dibuat/diubah (semuanya BELUM di-commit setelah `dc689c4`):
    - `app/Models/User.php` (diubah: relasi roles/primaryRole, hasRole, isActive; `#[Fillable]` tanpa status dan primary_role_id).
    - `app/Modules/IdentityAccess/Models/Role.php`, `Permission.php`.
    - `app/Modules/IdentityAccess/Http/Controllers/LoginController.php` (login username/email, rate limit, audit).
    - `app/Modules/SystemAdministration/Models/AuditLog.php` (append-only), `Services/AuditLogger.php`.
    - `app/Console/Commands/CreateSuperAdmin.php`.
    - `database/migrations/2026_11_12_100000_create_roles_and_permissions_tables.php`, `2026_11_12_100100_add_identity_columns_to_users_table.php`, `2026_11_12_100200_create_audit_logs_table.php`.
    - `database/seeders/RoleSeeder.php`.
    - `routes/web.php` (diganti: /, /login, /logout, /dashboard).
    - `resources/views/layouts/base.blade.php`, `auth/login.blade.php`, `dashboard.blade.php`; `public/css/karaksa.css` (design token CSS biasa, belum Tailwind).
    - Kedua master file diedit (lihat catatan format di bawah).
- Migration/schema/database: tabel domain belum ada. Tabel identitas: `users` (+username, phone, status, primary_role_id, locale, theme, two_factor_enabled, must_change_password, last_login_at), `roles`, `permissions`, `role_permissions`, `user_roles`, `audit_logs`. Sesi memakai driver database. Strategi ID: BIGINT (keputusan default sesi ini).
- Dependency/configuration: tidak ada paket baru. `npm install` belum dijalankan; Tailwind/Alpine belum dipasang (butuh persetujuan pemilik).
- Error dan solusi:
    1. `create-project` menolak folder tidak kosong (subfolder `laravel` muncul) — pengguna menghapus dan mengulang.
    2. Halaman awal error `sessions doesn't exist` — diselesaikan `php artisan migrate`.
    3. Dua perintah ditempel sekaligus: perintah kedua terbaca sebagai nama Super Admin — diperbaiki lewat tinker. Pelajaran: jalankan perintah interaktif sendirian.
    4. Zona waktu: `created_at` audit tercatat UTC (07:17 vs 14:17 WIB). BELUM diperbaiki.
- Command dan hasil: lihat bukti di atas. `php artisan migrate`, `db:seed --class=RoleSeeder`, `karaksa:create-super-admin`, dan query MySQL berhasil.
- Tes dan bukti: belum ada tes otomatis. Hanya uji manual di browser dan query MySQL.
- Git branch/status: `master`; satu-satunya commit `dc689c4` (Fase 0). Semua pekerjaan Fase 1 dan edit master file belum di-commit.
- Backup: snapshot Git `dc689c4` saja.
- Risiko/TBD: master file diubah otomatis oleh editor saat disimpan (baris kosong, spasi ujung baris); bagian `# 23` di Prompt kemungkinan ganda (lihat Prompt); user MySQL `root` tanpa password hanya untuk lokal; semua TBD pada 16.2 tetap berlaku (tarif, rasio maggot, ambang approval, hosting, dst.).
- Next step spesifik: (1) set `APP_TIMEZONE=Asia/Jakarta` dan cek `config/app.php`; (2) `git diff --stat` lalu minta persetujuan pemilik untuk commit Fase 1 langkah 1–4; (3) Tailwind+Alpine+layout aplikasi (minta persetujuan `npm install`); (4) seed permission dan Gate.
- Instruksi sesi berikutnya: pengguna ingin progres cepat dan sedikit urusan administratif. Jangan periksa ulang format master file kecuali pengguna meminta. Satu langkah utama per balasan. File diberikan sebagai zip berstruktur folder (pengguna Windows, Laragon, VS Code, terminal Laragon). Jalankan perintah interaktif sendirian. Jangan membuat ulang proyek atau database; jangan `migrate:fresh`.

    17.8 Checkpoint — 12 November 2026, ±15:10 WIB (Sesi 2)

Checkpoint ini MENGGANTIKAN "Next step spesifik" dan "Instruksi sesi berikutnya" pada 17.7. Isi 17.7 tetap berlaku sebagai riwayat.

Fase: 1 — Foundation (sedang dikerjakan).
Modul aktif: IdentityAccess (izin, manajemen pengguna, password, sesi) dan SystemAdministration (audit).
Status keseluruhan: Fondasi aplikasi web berjalan: layout Tailwind/Alpine, izin per role dan Gate, manajemen pengguna, ganti password wajib, timeout sesi, dan daftar sesi aktif. Belum ada 2FA, reset password via email, pilihan bahasa ID/EN, pencarian/notifikasi di topbar, API v1, halaman error khusus, dan pemantauan sesi oleh Super Admin.
Selesai dan bukti:
Zona waktu Asia/Jakarta — Terverifikasi (tinker: Asia/Jakarta | 2026-11-12 14:29:28; baris audit baru tercatat WIB). Akar masalah: config/app.php baris 'timezone' => 'UTC' tidak membaca .env; diganti env('APP_TIMEZONE', 'Asia/Jakarta'); .env berisi APP_TIMEZONE=Asia/Jakarta.
Tailwind 4 + Alpine 3 + Vite + layout aplikasi (sidebar collapsible, topbar, drawer mobile, tema terang/gelap, menu profil, Keluar) — Diuji manual di browser (screenshot dashboard; pengguna melaporkan tombol ciutkan sidebar, ganti tema, dan Keluar berhasil). APP_LOCALE=id agar Chrome tidak menerjemahkan halaman otomatis.
Seed izin dan Gate — Terverifikasi: db:seed --class=PermissionSeeder DONE; 94 izin; jumlah izin per role: super_admin=94, admin_operasional=48, petugas_pemilahan=10, petugas_bank_sampah=14, operator_maggot=12, operator_lele=11, petugas_residu=10, bendahara=26, petugas_kemitraan=14, nasabah=6; racl can finance.approve=true, izin tak dikenal=false.
Manajemen pengguna (daftar/cari/filter, buat akun, ubah, aktif/nonaktif dengan alasan) — Diuji manual: akun uji.pemilahan (Petugas Pemilahan) berhasil dibuat (screenshot); audit user.created, user.deactivated, auth.login_failed (login saat nonaktif ditolak), user.activated, auth.login berurutan dengan jam WIB.
Ganti password wajib saat login pertama (middleware, form, audit auth.password_changed) — Diuji manual: pengguna melaporkan "berhasil" untuk 5 langkah uji.
Timeout sesi + peringatan + tombol "Tetap masuk" — Diuji manual dengan batas 1 menit sementara: pengguna melaporkan "berhasil".
Daftar sesi aktif (/sessions) — Dibuat; hanya tampilan daftar yang terlihat (screenshot: satu baris "Chrome di Windows — Sesi ini", IP 127.0.0.1). Uji akhiri sesi dan audit BELUM dilakukan.
Sedang dikerjakan: uji Sesi aktif (akhiri satu sesi, akhiri semua sesi lain, audit auth.session_revoked dan auth.sessions_revoked_all).
Belum dikerjakan (sisa Fase 1): 2FA (wajib Super Admin, Admin Operasional, Bendahara); reset password via tautan email; pilihan bahasa ID/EN dan terjemahan pesan validasi; pencarian dan notifikasi di topbar; pemantauan/pengakhiran sesi pengguna lain oleh Super Admin; daftar password umum/lemah lokal; API v1 dasar; halaman error khusus dan logging; migrasi halaman login ke Tailwind.
Ditunda/terhambat: Flutter (Fase 10) belum dicek. Rate limit login (5 percobaan/menit) dikodekan tetapi belum diuji. Pesan "Sesi berakhir…" di halaman login belum terkonfirmasi tampil (kunci error login ditebak karena login.blade.php belum dibaca).
File dibuat/diubah sejak 17.7 (SEMUA BELUM di-commit):
.env (APP_TIMEZONE, APP_LOCALE=id); config/app.php (satu baris timezone).
package.json, package-lock.json (npm install + alpinejs); vite.config.js; resources/css/app.css (Tailwind 4, token warna --kw-\*, @source paginasi); resources/js/app.js (Alpine + komponen sessionTimer).
bootstrap/providers.php (mendaftarkan IdentityAccessServiceProvider); app/Models/User.php (permissionCodes(), hasPermission(), sessionTimeoutMinutes()).
app/Modules/IdentityAccess/: Providers/IdentityAccessServiceProvider.php (Gate::before untuk ability modul.aksi, middleware web, memuat route), routes.php, Http/Controllers/{UserController,PasswordController,SessionController}.php, Http/Middleware/{EnsurePasswordChanged,EnforceSessionTimeout}.php, Services/UserManager.php, Support/UserAgentSummary.php.
database/seeders/PermissionSeeder.php.
Views: layouts/app.blade.php (layout baru), dashboard.blade.php (diganti), users/{index,create,edit,\_form,\_actions}.blade.php, auth/change-password.blade.php, sessions/index.blade.php.
Tidak diubah: layouts/base.blade.php, auth/login.blade.php, public/css/karaksa.css, LoginController, routes/web.php.
Migration/schema/database: tidak ada migrasi baru. Tabel izin diisi seeder; tabel sessions dipakai untuk daftar sesi. Akun uji uji.pemilahan ada di database dev. Batas sesi petugas_pemilahan sempat diturunkan ke 1 menit untuk uji dan HARUS kembali 30 (jalankan php artisan db:seed --class=RoleSeeder); pengembalian ini belum dikonfirmasi pengguna.
Dependency/configuration: npm install (55 paket) dan npm install alpinejs (3 paket), 0 vulnerabilities; tailwindcss ^4, vite ^8, laravel-vite-plugin ^3.1, alpinejs ^3.17.5. Persetujuan pemilik diberikan ("setuju").
Error dan solusi:
Zona waktu masih UTC setelah .env benar — config/app.php memakai nilai tetap; diperbaiki satu baris.
Halaman tampil "Dasbor"/"LIMBAH KARAKSA" — terjemahan otomatis Chrome; diatasi APP_LOCALE=id dan mematikan terjemahan untuk situs ini.
Command dan hasil: php artisan config:clear; tinker timezone; npm install, npm install alpinejs, npm run build (pengguna melaporkan berhasil); db:seed --class=PermissionSeeder DONE; tinker jumlah izin dan audit log (lihat bukti di atas).
Tes dan bukti: hanya uji manual di browser dan query tinker. Belum ada tes otomatis. Belum terkonfirmasi: menu Pengguna tersembunyi untuk akun tanpa izin users.view; pesan timeout di halaman login; uji akhiri sesi.
Keputusan teknis default sesi ini (dapat diubah pemilik): (a) pemetaan izin per role di PermissionSeeder mengikuti 3.2 dan 3.3; izin approve hanya untuk Super Admin dan Bendahara karena ambang approval masih TBD; (b) hanya Super Admin yang boleh memberi role yang mewajibkan 2FA (Super Admin, Admin Operasional, Bendahara) dan mengelola akun pemegangnya; (c) Admin Operasional tidak punya users.manage, jadi tidak dapat menonaktifkan akun; (d) Super Admin aktif terakhir tidak dapat dinonaktifkan atau kehilangan role; (e) Gate tidak memberi bypass Super Admin; izin Super Admin eksplisit lewat seeder; (f) password sementara diketik/dibuat acak di form, tanpa email; (g) sesi dirujuk lewat hash, bukan ID sesi asli.
Git branch/status: master; commit terakhir dc689c4; semua pekerjaan Fase 1 belum di-commit. ATURAN BARU PENGGUNA: jangan commit dulu; commit nanti setelah proyek mendekati selesai (minta persetujuan saat itu).
Backup: snapshot Git dc689c4 saja. Cadangan file: resources\views\dashboard.blade.php.bak (hapus atau abaikan sebelum commit) dan %TEMP%\karaksa-User.php.bak. Belum ada backup database.
Risiko/TBD: semua TBD 16.2 tetap berlaku; user MySQL root tanpa password hanya untuk lokal; kunci pesan error halaman login belum dipastikan; mail driver untuk OTP/reset belum ditentukan (gunakan driver log saat development; penyedia email produksi TBD).
Next step spesifik: (1) pastikan batas sesi role kembali normal: php artisan db:seed --class=RoleSeeder, lalu cek session_timeout_minutes role petugas_pemilahan = 30 lewat tinker; (2) selesaikan uji Sesi aktif (login racl di Incognito, akhiri sesi dari jendela utama, akhiri semua sesi lain, cek audit auth.session_revoked dan auth.sessions_revoked_all); (3) lanjut 2FA OTP email untuk Super Admin, Admin Operasional, dan Bendahara dengan mail driver log selama development.
Instruksi sesi berikutnya: pengguna ingin progres cepat dan sedikit urusan administratif. Satu langkah utama per balasan; format YANG HARUS KAMU LAKUKAN SEKARANG:. File diberikan sebagai zip berstruktur folder (Windows, Laragon, terminal Laragon; ekstrak dengan tar -xf %USERPROFILE%\Downloads\<nama>.zip -C .). Jalankan perintah interaktif sendirian. JANGAN commit sampai proyek mendekati selesai. Checkpoint (update kedua file master) hanya saat sesi mau habis atau saat pengguna bilang sesi mau habis. Baca dulu file yang akan diubah; file yang belum dibaca (mis. LoginController, auth/login.blade.php, layouts/base.blade.php) diminta lewat type. Jangan membuat ulang proyek, database, atau Super Admin; jangan migrate:fresh. Akhir MASTER SPECIFICATION KARAKSA WASTE
Dokumen ini harus diperbarui saat ada keputusan baru, perubahan scope, perubahan desain, atau checkpoint implementasi.

    17.9 Checkpoint — 13 November 2026, ±21:25 WIB (Sesi 3)

Checkpoint ini MENGGANTIKAN "Next step spesifik" dan "Instruksi sesi berikutnya" pada 17.8. Isi 17.7 dan 17.8 tetap berlaku sebagai riwayat. Catatan: Sesi 3 dikerjakan lintas dua hari (12-13 November 2026).

Fase: 1 — Foundation. Semua syarat Exit Fase 1 (login, akses role, API dasar, audit, layout inti) sudah Diuji. Modul dianggap siap pindah (Master Prompt 12.1) dengan sisa catatan di bawah.
Modul aktif: IdentityAccess (2FA, reset password, bahasa, API v1, aturan password) dan SystemAdministration (halaman Log Audit).
Status keseluruhan: Fondasi web dan API berjalan. Berikutnya Fase 2 (master data, nasabah, intake/pemilahan).
Selesai dan bukti (semua uji adalah uji manual pengguna di browser/curl, bukan tes otomatis):

- Batas sesi petugas_pemilahan kembali 30 menit — Terverifikasi (db:seed --class=RoleSeeder DONE; tinker mengeluarkan 30).
- 2FA OTP email — Diuji: login racl di Incognito menampilkan halaman "Verifikasi dua langkah" (email tersamar), kode dari storage/logs/laravel.log diterima, masuk dashboard; pengguna melaporkan "berhasil". BELUM diuji: kode salah, kedaluwarsa, 5x salah (terkunci), kirim ulang.
- Reset password via tautan email — Diuji: pengguna melaporkan "berhasil" (tautan dari laravel.log, password baru, login ulang). Belum diuji: tautan kedaluwarsa/dipakai ulang.
- Halaman error khusus — 404 Diuji (screenshot, kartu "Halaman tidak ditemukan"); 403 Diuji lewat uji Log Audit langkah 4 (uji.pemilahan membuka /audit-logs; pengguna melaporkan "sesuai"). 419/429/500/503 Dibuat, belum diuji.
- API v1 dasar (Laravel Sanctum) — Diuji: GET /api/v1/ping 200 (jam +07:00); POST /api/v1/auth/login (uji.pemilahan) sukses dengan token dan expires_at 7 hari; GET /api/v1/me dengan token mengembalikan profil, role, izin; token palsu ditolak 401 unauthenticated; POST /api/v1/auth/logout sukses ("Berhasil keluar."). Dibuat tetapi BELUM diuji: login API untuk role 2FA (token sementara + /auth/two-factor + /resend), PUT /api/v1/auth/password, throttle API, pencabutan token saat akun dinonaktifkan.
- Aturan password umum/lemah (NotCommonPassword) — Diuji: ganti password ke "Password123" ditolak di web (pengguna melaporkan "sesuai"). Logika aturan juga diuji terpisah dengan 12 contoh. Dipasang juga di reset password, API change password, dan password sementara di UserManager::create — Dibuat, belum diuji di sana.
- Pilihan bahasa ID/EN (SetLocale, LocaleController, lang/en.json, lang/id.json, tombol ID|EN di topbar dan login) — Diuji: pengguna melaporkan "sesuai". Cakupan terjemahan: sidebar, topbar, menu profil, peringatan sesi, login, dan halaman Log Audit. Halaman lain dan pesan validasi masih Indonesia.
- Halaman Log Audit (/audit-logs, izin audit.view, filter tanggal/modul/aksi/aktor, detail sebelum/sesudah, tabel desktop + kartu ponsel, baca-saja) — Diuji: pengguna melaporkan "sesuai".
- Daftar sesi aktif — tetap Dibuat. Uji "akhiri satu sesi" dan "akhiri semua sesi lain" DILEWATI atas permintaan pengguna ("jangan kebanyakan uji"); audit auth.session_revoked dan auth.sessions_revoked_all belum dibuktikan.
  Sedang dikerjakan: tidak ada pekerjaan setengah jadi.
  Belum dikerjakan / sisa dari Fase 1 (tidak menghalangi Fase 2): pemantauan/pengakhiran sesi pengguna lain oleh Super Admin; terjemahan halaman lain dan pesan validasi; pencarian global dan notifikasi di topbar (DIGESER ke Fase 8 karena isinya bergantung modul lain); ekspor audit (izin audit.export ada, fitur belum); migrasi halaman login ke Tailwind sepenuhnya (login masih memakai layouts/base.blade.php dan public/css/karaksa.css); pemeriksaan logging error produksi; uji rate limit login web.
  Ditunda/terhambat: Flutter (Fase 10) belum dicek. Mail driver produksi TBD.
  File dibuat/diubah sejak 17.8 (SEMUA BELUM di-commit):
- Baru: database/migrations/2026_11_12_150000_create_two_factor_challenges_table.php; app/Modules/IdentityAccess/Services/TwoFactorService.php; Http/Middleware/{EnsureTwoFactorVerified,EnsureApiAccess,SetLocale}.php; Http/Controllers/{TwoFactorController,PasswordResetController,LocaleController}.php; Http/Controllers/Api/V1/AuthController.php; Rules/NotCommonPassword.php; app/Http/Support/ApiResponse.php; app/Modules/SystemAdministration/Http/Controllers/AuditLogController.php; lang/en.json; lang/id.json; views auth/{two-factor,forgot-password,reset-password}.blade.php, errors/{layout,403,404,419,429,500,503}.blade.php, audit/{index,\_detail}.blade.php; routes/api.php (dibuat oleh install:api, lalu diganti isinya); config/sanctum.php tidak diperiksa.
- Diubah: LoginController.php (cabang 2FA); app/Modules/IdentityAccess/routes.php (2FA, reset password, locale, audit-logs); IdentityAccessServiceProvider.php (middleware web: SetLocale, EnforceSessionTimeout, EnsureTwoFactorVerified, EnsurePasswordChanged); EnsurePasswordChanged.php (izinkan locale.update); PasswordController.php dan UserManager.php (NotCommonPassword); app/Models/User.php (trait HasApiTokens); bootstrap/app.php (alias api.access, penanganan error JSON API); views auth/login.blade.php (tautan Lupa password, pilihan bahasa, **()), layouts/app.blade.php (tombol bahasa, menu Log Audit, **()).
- Catatan: file di atas dikirim sebagai zip dan dipasang pengguna; isi persisnya bisa dicek lewat repository (git status).
  Database/migration: migrasi baru yang sudah dijalankan: create_two_factor_challenges_table (2026_11_12_150000) dan create_personal_access_tokens_table (2026_11_12_153404, dari install:api). Tidak ada perubahan pada tabel yang sudah ada. Tabel two_factor_challenges menyimpan HMAC kode OTP, bukan kodenya. Reset password memakai tabel bawaan password_reset_tokens.
  Dependency/configuration: laravel/sanctum v4.4.0 dipasang lewat php artisan install:api (persetujuan pemilik: "setuju"). MAIL_MAILER harus log selama development (kode OTP dan tautan reset dibaca dari storage/logs/laravel.log).
  Error dan solusi: curl API tanpa output karena php artisan serve tidak berjalan (Connection refused) — jalankan php artisan serve di terminal terpisah. Menjalankan curl dengan placeholder PASSWORDMU/TOKENMU menghasilkan penolakan yang benar (401).
  Command dan hasil: db:seed --class=RoleSeeder DONE; tinker session_timeout_minutes = 30; php artisan migrate (two_factor_challenges) berhasil; php artisan install:api (Sanctum v4.4.0, migrasi personal_access_tokens DONE); curl ping/login/me/logout seperti di atas.
  Tes dan bukti: hanya uji manual (browser dan curl); belum ada tes otomatis. Lihat daftar "BELUM diuji" di atas.
  Keputusan teknis default sesi ini (dapat diubah pemilik): (a) OTP 6 digit, berlaku 10 menit, sekali pakai, maksimal 5 salah, kirim ulang 1x/menit, disimpan HMAC-SHA256 dengan APP_KEY; (b) wajib 2FA bila roles.requires_two_factor = true ATAU kode role termasuk super_admin/admin_operasional/bendahara (fail-closed); akun wajib 2FA tanpa email ditolak login dengan pesan hubungi Super Admin; (c) tautan reset password berlaku 60 menit (default Laravel), memakai akun aktif saja, pesan hasil sama untuk email terdaftar atau tidak, semua sesi lama dicabut; (d) kebijakan password: minimal 10 karakter, huruf dan angka, bukan password umum (daftar lokal, termasuk variasi leet/akhiran angka dan kata terkait aplikasi), bukan username atau bagian lokal email; (e) token API: kedaluwarsa 7 hari, token sementara 2FA 10 menit; format jawaban {success, message, data} / {success:false, message, code, errors}; (f) pilihan bahasa: akun (users.locale) lalu sesi lalu Indonesia; fallback locale Indonesia; kunci terjemahan = teks Indonesia (lang/id.json identik, lang/en.json terjemahan) sehingga setiap kunci baru HARUS ditambah ke kedua file; (g) rute /audit-logs sementara berada di routes.php IdentityAccess karena SystemAdministration belum punya ServiceProvider; (h) pencarian global dan notifikasi topbar digeser ke Fase 8.
  Git branch/status: master; commit terakhir dc689c4; semua pekerjaan Fase 1 belum di-commit. ATURAN PENGGUNA: jangan commit sampai proyek mendekati selesai (minta persetujuan saat itu). Belum diperiksa ulang di sesi ini: git status.
  Backup: snapshot Git dc689c4 saja; belum ada backup database. Cadangan lama: resources\views\dashboard.blade.php.bak (hapus atau abaikan sebelum commit).
  Risiko/TBD: semua TBD 16.2 tetap berlaku. Token API contoh (akun uji, sudah dicabut lewat logout) sempat tampil di percakapan; untuk akun asli jangan pernah menempel token. Email akun uji memakai email nyata pengguna; saat produksi, penyedia email (SMTP) harus dipilih lewat riset aktual. Kolom users.email wajib terisi untuk akun yang wajib 2FA. Sisa Fase 1 tidak diuji penuh (lihat daftar) dan masuk Final validation (Fase 11).
  Next step spesifik: (1) Sesi baru: ikuti protokol 17.4 — baca kedua master file, lalu minta pengguna menjalankan satu perintah gabungan: git status --short, php artisan migrate:status, php artisan route:list --except-vendor, lalu bandingkan dengan checkpoint ini. (2) Mulai Fase 2 — Master data, nasabah, intake/pemilahan: baca dulu bagian Fase 2 (roadmap), bagian nasabah/kategori/intake/pemilahan dan skema database terkait di spesifikasi, lalu rancang migrasi (customers dengan ID anggota, waste_categories/rates dengan tarif TBD sebagai konfigurasi, intake dan intake_items, sorting) dan minta persetujuan rancangan singkat sebelum menjalankan migrasi. Exit Fase 2: satu intake dapat dicatat dan diarahkan ke modul tujuan tanpa input ulang. (3) Opsional kecil bila pengguna mau: pemantauan sesi oleh Super Admin, uji akhiri sesi.
  Instruksi sesi berikutnya: pengguna ingin progres cepat dan sedikit urusan administratif; jangan menawarkan uji berlebihan. Satu langkah utama per balasan; format YANG HARUS KAMU LAKUKAN SEKARANG:. Pengguna memakai Windows, Laragon, VS Code, terminal Laragon. File diberikan sebagai zip berstruktur folder (ekstrak dengan tar -xf %USERPROFILE%\Downloads\<nama>.zip -C .). Jika perlu membaca beberapa file, berikan satu perintah for-loop yang mencetak semuanya dengan judul ===== nama file ===== (pengguna menempel hasilnya); jangan menyuruh membuka Notepad. Jalankan perintah interaktif (artisan serve, install) sendirian. JANGAN commit sampai proyek mendekati selesai. Checkpoint (update kedua file master) hanya saat sesi mau habis atau saat pengguna bilang sesi mau habis. Baca file yang akan diubah sebelum menimpanya; jangan menebak nama class atau kolom. Jangan membuat ulang proyek, database, atau Super Admin; jangan migrate:fresh. Terjemahan: setiap teks baru dibungkus \_\_() dan ditambahkan ke lang/id.json serta lang/en.json.

                17.10 Checkpoint — 13 November 2026 (Sesi 4)

Checkpoint ini MENGGANTIKAN "Next step spesifik" dan "Instruksi sesi berikutnya" pada 17.9. Isi 17.7 sampai 17.9 tetap berlaku sebagai riwayat.

Fase: 2 — Master data dan intake/pemilahan (sedang dikerjakan). Fase 1 tetap selesai.
Modul aktif: Customer dan WasteSorting (baru tahap database).
Status keseluruhan: Skema database Fase 2 sudah ada di DB lokal. Belum ada model lengkap, layanan, izin, route, atau halaman untuk modul ini.
Selesai dan bukti:

- Pemeriksaan awal sesi: git branch master; git status menunjukkan perubahan Fase 1 belum di-commit; migrate:status menunjukkan 8 migrasi Ran (3 bawaan + 5 Fase 1); route:list 33 route — Terverifikasi, cocok dengan checkpoint 17.9.
- Rancangan 8 tabel Fase 2 disetujui pemilik ("setuju").
- 8 migrasi dijalankan lewat php artisan migrate, semuanya DONE — Diuji (batch 1: 2026_11_13_100000 code_sequences, \_100100 customer_categories, \_100200 customers, \_100300 waste_categories, \_100400 waste_rates; batch 2: 2026_11_13_110000 waste_intakes, \_110100 waste_intake_items, \_110200 special_waste_records).
- CustomerCategorySeeder dan WasteCategorySeeder dijalankan, keduanya DONE — Diuji sebatas output perintah. Isi tabel belum dilihat langsung di MySQL.
  Sedang dikerjakan: tidak ada pekerjaan setengah jadi.
  Belum dikerjakan (sisa Fase 2): model Customer, layanan pembuat kode (code_sequences, kunci baris saat dipakai), izin dan menu Nasabah, route, halaman daftar/tambah/ubah nasabah, terjemahan ID/EN; pengelolaan kategori sampah dan tarif (draft/approved/retired, tanpa menimpa versi lama); form intake dan item; konfirmasi intake; pembuatan otomatis special_waste_records dari item B3/khusus; pembatalan intake dengan alasan dan audit.
  Ditunda/terhambat: material_transfers dibuat nanti di Fase 3-5. Kolom bukti catatan B3 ditambah di Fase 8 (tabel dokumen). Flutter (Fase 10) belum dicek.
  File dibuat/diubah sejak 17.9 (SEMUA BELUM di-commit; dikirim sebagai zip fase2-migrasi-1 dan fase2-migrasi-2, lalu diekstrak pengguna):
- database/migrations/2026_11_13_100000 sampai \_100400 (5 file) dan 2026_11_13_110000 sampai \_110200 (3 file), nama lengkap di atas.
- database/seeders/CustomerCategorySeeder.php (rumah_tangga, umkm, mitra_lembaga; firstOrCreate) dan WasteCategorySeeder.php (pet, kardus, kertas, logam, minyak_jelantah, organik, residu, b3_khusus; unit kg; tanpa tarif; firstOrCreate).
- app/Modules/Customer/Models/CustomerCategory.php dan app/Modules/WasteSorting/Models/WasteCategory.php (model kecil, atribut #[Fillable]) — Dibuat, baru dipakai seeder.
  Database/migration: delapan tabel baru ada. Tidak ada tabel Fase 1 yang diubah. Kolom: customers (user*id nullable unik, member_code unik, customer_category_id, name, phone, address, status, joined_at, created_by); waste_categories (code unik, name, classification, unit, is_active); waste_rates (waste_category_id, rate DECIMAL 15,2, effective_from/to, status, created_by, approved_by, approved_at); waste_intakes (intake_code unik, customer_id nullable, source_type, source_name, received_at, operator_id, status, confirmed*\_, cancelled\_\_, cancel_reason, notes); waste_intake_items (waste_intake_id, waste_category_id, weight DECIMAL 10,3, unit, waste_rate_id nullable, rate_snapshot nullable, calculated_value nullable, destination_module, status, notes); special_waste_records (record_code unik, waste_intake_item_id unik, waste_category_id, weight, unit, source_name, handling_destination, status, notes, created_by). Semua foreign key restrictOnDelete (kecuali kolom aktor yang nullOnDelete).
  Dependency/configuration: tidak ada perubahan.
  Error dan solusi: tidak ada error pada sesi ini.
  Command dan hasil: git branch --show-current, git status --short, migrate:status, route:list --except-vendor (cocok dengan checkpoint); php artisan migrate (2 kali, 8 migrasi DONE); db:seed --class=CustomerCategorySeeder dan WasteCategorySeeder (DONE).
  Tes dan bukti: hanya output perintah. Belum ada tes otomatis. Container Claude tidak memiliki PHP, jadi sintaks tidak pernah diperiksa mesin selain lewat perintah pengguna.
  Keputusan teknis default sesi ini (dapat diubah pemilik): (a) ID BIGINT; berat DECIMAL(10,3) kg; uang DECIMAL(15,2) — presisi final tetap TBD; (b) tarif tidak di-seed, nilai item kosong dan ditandai "tarif belum diatur" bila tarif belum ada; (c) nilai status: waste_rates draft|approved|retired; waste_intakes draft|confirmed|cancelled; waste_intake_items pending|routed|cancelled; source_type customer|general|partner; classification bernilai|organik|residu|b3_khusus; destination_module bank_sampah|organik|residu|b3_khusus; (d) intake confirmed tidak diubah/dihapus, koreksi lewat pembatalan dengan alasan dan audit; (e) customers punya kolom name karena nasabah tanpa akun login tidak punya nama di users; (f) rencana format kode: NSB-2026-0001 (nasabah), INT-2026-000001 (intake), lewat code_sequences; prefix catatan B3 belum ditetapkan; (g) satuan minyak jelantah (kg atau liter) masih TBD, sementara kg.
  Git branch/status: master; commit terakhir dc689c4; seluruh pekerjaan Fase 1 dan Fase 2 belum di-commit. ATURAN PENGGUNA: jangan commit sampai proyek mendekati selesai.
  Backup: snapshot Git dc689c4 saja; belum ada backup database.
  Risiko/TBD: semua TBD 16.2 tetap berlaku (tarif, rasio maggot, ambang approval, dll). Tumpang tindih tanggal tarif belum dicegah di database, harus dicegah di layanan tarif.
  Next step spesifik: (1) minta pengguna menjalankan satu perintah yang mencetak database\seeders\PermissionSeeder.php, resources\views\layouts\app.blade.php, resources\views\users\index.blade.php, resources\views\users_form.blade.php, bootstrap\providers.php (for-loop dengan judul ===== nama file =====); (2) buat paket modul Nasabah dalam satu zip: model Customer, layanan pembuat kode anggota NSB-tahun-nomor yang aman dari ganda, izin (tambah ke PermissionSeeder tanpa menimpa pola yang ada), route, halaman daftar/tambah/ubah, terjemahan ke lang/id.json dan lang/en.json, audit; (3) lanjut tarif/kategori sampah, lalu intake.
  Instruksi sesi berikutnya: pengguna ingin progres cepat dan sedikit urusan administratif; jangan menawarkan uji berlebihan. Satu langkah utama per balasan; format YANG HARUS KAMU LAKUKAN SEKARANG:. Windows, Laragon, VS Code, terminal Laragon. File diberikan sebagai zip berstruktur folder (tar -xf %USERPROFILE%\Downloads\<nama>.zip -C .). Perintah interaktif dijalankan sendirian. JANGAN commit sampai proyek mendekati selesai. Checkpoint hanya saat sesi mau habis atau pengguna bilang sesi mau habis. Baca file sebelum menimpanya; jangan menebak nama class atau kolom. Jangan membuat ulang proyek, database, atau Super Admin; jangan migrate:fresh. Terjemahan: setiap teks baru dibungkus \_\_() dan masuk ke lang/id.json dan lang/en.json.

## 17.11 Checkpoint — 14 sampai 17 November 2026 (Sesi 5)

Checkpoint ini MENGGANTIKAN "Next step spesifik" dan "Instruksi sesi berikutnya" pada 17.10. Isi 17.7 sampai 17.10 tetap berlaku sebagai riwayat.

- Fase: Fase 2, 3, 4, dan 5 SELESAI dan Diuji manual oleh pemilik (balasan "lolos" pada setiap paket). Fase 1 tetap selesai. Berikutnya Fase 6 (Keuangan dan kemitraan).
- Modul aktif: IdentityAccess, SystemAdministration (audit), Customer, WasteSorting (kategori, tarif, intake), WasteBank, OrganicMaggot, Residue, Catfish, dan Inventory (hanya model StockLocation sebagai master lokasi stok).
- Status keseluruhan: Alur inti dari penerimaan sampah sampai nasabah, bank sampah, maggot, residu, dan lele berjalan di web. Satu intake yang dikonfirmasi otomatis diarahkan: item bernilai menjadi setoran Bank Sampah (sumber nasabah), item organik menjadi intake organik, item residu menjadi catatan residu, item B3/khusus menjadi catatan B3. Belum ada modul Keuangan (buku kas), Inventaris, fitur pendukung, dashboard/laporan, PWA, dan Flutter.

Selesai dan bukti (semua uji adalah uji manual pemilik di browser; bukan tes otomatis):

- Fase 2 — Nasabah (kode `NSB-tahun-0001`), kategori sampah (tambah/ubah/aktif-nonaktif), tarif berversi (draft, setujui, batalkan, versi lama berakhir otomatis, tanggal tidak boleh lampau dan harus setelah versi sebelumnya), intake pemilahan (draft, ubah, konfirmasi, tarif dan nilai disalin, pengarahan ke modul tujuan, catatan B3 otomatis, pembatalan beralasan). Diuji: Atung dan Novi dibuat (`NSB-2026-0001/0002`); audit `customer.created/deactivated/activated` lengkap; tarif Kardus uji Rp 1.000; intake draft, konfirmasi, pembatalan lolos.
- Fase 3 — Setoran Bank Sampah dibuat otomatis saat intake nasabah dikonfirmasi (`DEP-tahun-000001`), diverifikasi menambah saldo lewat buku besar `customer_bank_ledger`; setoran tanpa tarif tidak dapat diverifikasi; penarikan saldo (`WDR-tahun-000001`) minimum Rp 5.000 dengan alur menunggu, disetujui/ditolak, dibayar, dibatalkan; pembuat tidak boleh menyetujui atau membayar sendiri (diuji dengan akun `uji.banksampah`); reversal setoran; pembatalan intake ditolak bila setoran sudah diverifikasi. Diuji: lolos pada C1, C2, C3.
- Fase 4 — Aturan konversi organik ke kredit maggot berversi; intake organik (`ORG-tahun-000001`) dikonfirmasi dengan berat diterima; kredit masuk buku besar `customer_maggot_ledger`; reversal; produk maggot (segar, kering, olahan) dan lokasi stok di-seed; batch (`MGB-tahun-0001`), panen, buku pergerakan stok `maggot_batch_movements`; penebusan (`RDM-tahun-000001`, atomik: kredit dan stok berkurang dalam satu transaksi, minimum 50 gram); penjualan (`SAL-tahun-000001`); pakan lele (`FDU-`) dan susut/rusak/kedaluwarsa (`LSS-`) lewat `maggot_stock_outs`. Diuji: lolos pada D1 sampai D4.
- Fase 5 — Residu: catatan (`RSD-tahun-000001`), verifikasi berat/lokasi/tindakan, pembuangan (`DSP-`), reversal, peringatan larangan membakar B3. Lele: kolam (`KLM-tahun-0001`), tebar (`TBR-`), observasi (`OBS-`), kematian (`MTL-`), panen (`PNL-`), buku populasi `fish_population_movements` dengan penanda estimasi, penyesuaian beralasan dari observasi, pakan maggot terhubung ke kolam (`maggot_stock_outs.pond_id`), penjualan hasil panen (`SLF-`) dibatasi sisa berat. Diuji: lolos pada E1, E2, E3.
- Semua aksi di atas tercatat di Log Audit (modul: sorting, waste_bank, maggot, residue, catfish, customers, waste_rates, waste_categories) — Diuji di beberapa paket lewat filter Aksi.

Sedang dikerjakan: tidak ada pekerjaan setengah jadi.

Belum dikerjakan / sisa dari Fase 2 sampai 5 (tidak menghalangi Fase 6):

- Akun login untuk nasabah (kolom `customers.user_id` ada tetapi kosong); halaman detail nasabah; ekspor (izin `*.export` ada, fitur belum).
- Halaman pengelolaan produk maggot dan lokasi stok (sekarang hanya data seeder).
- Penerimaan/pengeluaran kas belum tercatat di buku kas: `bank_payouts.cash_transaction_id`, `maggot_sales.cash_transaction_id`, `fish_sales.cash_transaction_id` sudah disiapkan sebagai penghubung ke Fase 6.
- Pakan non-maggot (pelet) belum bisa dicatat; menunggu modul Inventaris (Fase 7).
- Bukti dan dokumen (catatan B3, residu) masih berupa referensi teks; penyimpanan file menunggu Fase 8 dan keputusan penyedia file/ukuran upload (TBD).
- Terjemahan: halaman baru memakai `__()` dan masuk `lang/id.json` dan `lang/en.json` (kini 624 kunci, sama persis di kedua file); beberapa halaman lama (Pengguna) masih Indonesia saja.
- Uji kasus tepi yang belum dilakukan: klik ganda bersamaan (kunci anti-duplikat ada tetapi belum diuji paralel), batas konkurensi, tab ganda, dan seluruh jalur 2FA/API yang disebut belum diuji di 17.9.

Ditunda/terhambat: Flutter (Fase 10) belum dicek. Mail driver produksi TBD. Aturan kapasitas kolam (blokir atau peringatan) TBD: kini hanya peringatan.

File dibuat/diubah sejak 17.10 (SEMUA BELUM di-commit; dikirim sebagai zip dan dipasang pemilik). Ringkasan per paket:

- Fase 2: `app/Support/CodeSequence.php`; modul Customer (`Models/Customer.php`, `Services/CustomerManager.php`, `Http/Controllers/CustomerController.php`, `Providers/CustomerServiceProvider.php`, `routes.php`); modul WasteSorting (`Models/{WasteCategory,WasteRate,WasteIntake,WasteIntakeItem,SpecialWasteRecord}.php`, `Services/{RateManager,IntakeManager}.php`, `Http/Controllers/{WasteRateController,IntakeController}.php`, `Providers/WasteSortingServiceProvider.php`, `routes.php`); views `customers/*`, `waste_rates/*`, `sorting/*`.
- Fase 3: modul WasteBank (`Models/{BankDeposit,BankLedgerEntry,BankWithdrawal,BankPayout}.php`, `Services/{BankLedger,DepositManager,WithdrawalManager}.php`, `Http/Controllers/{BankController,WithdrawalController}.php`, provider, routes); views `bank/*`.
- Fase 4: modul OrganicMaggot (`Models/{MaggotConversionRule,OrganicIntake,MaggotLedgerEntry,MaggotProduct,MaggotBatch,MaggotHarvest,MaggotBatchMovement,MaggotRedemption,MaggotSale,MaggotStockOut}.php`, `Services/{MaggotLedger,ConversionRuleManager,OrganicIntakeManager,MaggotStock,BatchManager,RedemptionManager,SaleManager,StockOutManager}.php`, controllers `{MaggotController,RuleController,BatchController,RedemptionController,SaleController,StockOutController}.php`, provider, routes); `app/Modules/Inventory/Models/StockLocation.php`; seeder `StockLocationSeeder`, `MaggotProductSeeder`; views `maggot/*`.
- Fase 5: modul Residue (`Models/{ResidualRecord,ResidualDisposal}.php`, `Services/ResidueManager.php`, `Http/Controllers/ResidueController.php`, provider, routes); modul Catfish (`Models/{FishPond,FishStocking,FishObservation,FishMortality,FishHarvest,FishPopulationMovement,FishSale}.php`, `Services/{PopulationLedger,PondManager,CatfishManager,FishSaleManager}.php`, controllers `{PondController,FishSaleController}.php`, provider, routes); views `residue/*`, `catfish/*`.
- Diubah berulang: `bootstrap/providers.php` (mendaftarkan semua provider modul), `resources/views/layouts/app.blade.php` (menu Pemilahan, Nasabah, Bank Sampah, Tarif Sampah, Maggot, Residu, Lele, Log Audit), `lang/id.json` dan `lang/en.json`.
- `PermissionSeeder` TIDAK diubah: izin `customers.*`, `sorting.*`, `waste_bank.*`, `maggot.*`, `residue.*`, `catfish.*` sudah ada sejak Fase 1.

Database/migration (semua Ran, Diuji lewat `php artisan migrate` DONE):

- Fase 3: `2026_11_15_100000_create_bank_deposits_table`, `_100100_create_customer_bank_ledger_table`, `_110000_create_bank_withdrawal_requests_table`, `_110100_create_bank_payouts_table`.
- Fase 4: `2026_11_16_100000_create_maggot_conversion_rules_table`, `_100100_create_organic_intakes_table`, `_100200_create_customer_maggot_ledger_table`; `2026_11_17_100000_create_stock_locations_table`, `_100100_create_maggot_products_table`, `_100200_create_maggot_batches_table`, `_100300_create_maggot_harvests_table`, `_100400_create_maggot_batch_movements_table`; `2026_11_18_100000_create_maggot_redemptions_table`, `_100100_create_maggot_sales_table`; `2026_11_19_100000_create_maggot_stock_outs_table`.
- Fase 5: `2026_11_20_100000_create_residual_records_table`, `_100100_create_residual_disposals_table`; `2026_11_21_100000_create_fish_ponds_table`, `_100100_create_fish_stockings_table`, `_100200_create_fish_observations_table`, `_100300_create_fish_mortalities_table`, `_100400_create_fish_harvests_table`, `_100500_create_fish_population_movements_table`; `2026_11_22_100000_add_pond_id_to_maggot_stock_outs_table` (menambah kolom nullable, tidak destruktif), `_100100_create_fish_sales_table`.
- Pola umum: ID BIGINT; uang DECIMAL(15,2); berat DECIMAL(10,3) atau (12,3); kredit maggot DECIMAL(15,3); semua foreign key restrictOnDelete kecuali kolom aktor (nullOnDelete); buku besar dan buku pergerakan hanya ditambah (tidak diubah/dihapus) dengan unique (reference_type, reference_id, entry/movement_type) sebagai pengaman idempotensi.
- Seeder dijalankan: `StockLocationSeeder` (Area Budidaya Maggot, Gudang Utama, Area Bank Sampah, Area Kolam Lele, Area Residu), `MaggotProductSeeder`. Keduanya idempotent.

Dependency/configuration: tidak ada paket atau konfigurasi baru.

Error dan solusi (sesi ini):

1. `tar -a -c -f %USERPROFILE%\Downloads\x.zip` gagal ("Cannot connect to C: resolve failed"): terminal Laragon memakai GNU tar. Solusi: PowerShell `Compress-Archive` dan `Expand-Archive`; zip tidak dibuat di Downloads karena folder `C:\Users\Pongo\Downloads` tidak ada di mesin pemilik.
2. Zip buatan Windows memakai backslash dan `unzip` Linux memberi peringatan: baca dengan Python `zipfile`.
3. Halaman Setoran error "Table bank_deposits doesn't exist": `migrate` belum dijalankan; diselesaikan `php artisan migrate`.
4. Dropdown Lokasi kosong: seeder belum dijalankan; diselesaikan `db:seed --class=StockLocationSeeder` dan `MaggotProductSeeder`.
5. Brace expansion `mkdir -p a/{b,c}` tidak jalan di `sh`; gunakan loop.

Command dan hasil: setiap paket dijalankan dengan satu baris `Expand-Archive`, `php artisan migrate`, `php artisan optimize:clear`, dan `route:list --path=<modul>`; semuanya berhasil sesuai laporan pemilik.

Tes dan bukti: hanya uji manual di browser. Container Claude tidak memiliki PHP, jadi sintaks tidak pernah diperiksa mesin selain lewat perintah pemilik. Setiap paket diperiksa statis oleh skrip (keseimbangan tag Blade dan kelengkapan kunci terjemahan).

Git branch/status: `master`; commit terakhir `dc689c4`; SELURUH pekerjaan Fase 1 sampai 5 belum di-commit. ATURAN PEMILIK: jangan commit sampai proyek mendekati selesai (minta persetujuan saat itu).

Backup: snapshot Git `dc689c4` saja; belum ada backup database. Cadangan sementara di `%TEMP%` (kw-_.bak, kw2-_.bak) dan `resources\views\dashboard.blade.php.bak` boleh dihapus.

Data uji yang masih ada di database dev (sengaja dibiarkan; perintah pembersihan ditawarkan jika diminta): nasabah Atung dan Novi, akun uji `uji.pemilahan` dan `uji.banksampah`, tarif Kardus uji Rp 1.000 beserta versinya, aturan konversi organik uji, batch, panen, penjualan, penarikan, kolam, dan transaksi uji lainnya. Tarif yang sudah disetujui tidak dapat dihapus lewat aplikasi.

Keputusan teknis default sesi ini (dapat diubah pemilik):

- Kode: NSB (nasabah, 4 digit), INT (intake, 6), DEP (setoran), WDR (penarikan), B3 (catatan B3, 4 digit; awalan belum ditetapkan master), ORG, RDM, SAL (penjualan maggot), MGB (batch, 4), FDU/LSS (pakan/susut), RSD, DSP, KLM (kolam, 4), TBR, OBS, MTL, PNL, SLF (penjualan lele). Semua lewat `code_sequences` per awalan dan tahun, dikunci saat dipakai.
- Hal TBD yang SENGAJA tidak diisi: tarif sampah dan rasio konversi maggot (tampil "belum diatur"); ambang approval; harga jual maggot dan lele (diketik manual per transaksi).
- Tarif dan aturan konversi: tanggal berlaku tidak boleh lampau dan harus setelah versi sebelumnya; versi lama berakhir sehari sebelum versi baru mulai. Karena itu setoran atau intake organik yang dikonfirmasi saat tarif/aturan belum ada tidak dapat diverifikasi/dikonfirmasi; jalurnya batalkan intake lalu catat ulang.
- Setoran: dibuat otomatis hanya untuk sumber nasabah dan item bertujuan bank_sampah; saldo bertambah saat diverifikasi (`waste_bank.edit`). Reversal setoran (`waste_bank.reverse`) ditolak bila saldo tersedia tidak cukup. Pembatalan intake ditolak bila ada setoran terverifikasi.
- Penarikan: minimum Rp 5.000; permintaan pending atau approved tidak mengurangi saldo ledger tetapi mengurangi "saldo tersedia" untuk permintaan baru; saldo berkurang hanya saat dibayar; setujui, bayar, dan tolak oleh orang lain (maker-checker) dengan izin `waste_bank.approve/reject`; permintaan dicatat petugas atas nama nasabah karena akun login nasabah belum ada; kunci anti klik ganda per formulir.
- Kredit maggot: satuan kredit = gram maggot setara; penebusan 1 kredit = 1 gram untuk semua bentuk produk; minimum 50 gram; penebusan mengurangi kredit dan stok batch atomik; tidak ada tahap persetujuan; kredit hanya untuk sumber nasabah; intake organik non-nasabah dikonfirmasi tanpa kredit.
- Stok maggot per (batch, produk) dari pergerakan; batch ditutup tidak menerima panen baru tetapi stok tetap bisa dipakai; reversal panen ditolak bila stok terpakai.
- Status catatan B3 diperluas dengan `cancelled` (master hanya `recorded|handed_over`) saat intake dibatalkan.
- Residu: tidak ada saldo/kredit nasabah; sisa = berat diterima dikurangi pembuangan tercatat; tindakan penanganan dan tujuan berupa teks bebas; tidak ada fitur pembakaran/tungku; pembatalan intake ditolak bila ada pembuangan tercatat.
- Lele: populasi per kolam dari buku populasi bertanda estimasi; observasi yang berbeda dari populasi tercatat membuat penyesuaian beralasan; kapasitas kolam hanya peringatan; kolam berisi ikan tidak dapat dinonaktifkan; reversal panen ditolak bila sudah ada penjualan tercatat; penjualan dibatasi sisa berat panen.
- Izin reversal (`sorting.reverse`, `waste_bank.reverse`, `maggot.reverse`, `residue.reverse`, `catfish.reverse`) saat ini hanya dimiliki Super Admin; persetujuan tarif dan aturan konversi (`waste_bank.approve`, `maggot.approve`) hanya Super Admin dan Bendahara/Super Admin sesuai pemetaan seeder.
- Konteks teknis: kunci terjemahan = teks Indonesia; setiap teks baru wajib masuk `lang/id.json` dan `lang/en.json` (tidak boleh beda himpunan kunci).

Risiko/TBD: semua TBD 16.2 tetap berlaku. Peringatan konteks: sesi ini sangat panjang; pada sesi baru jangan membangun ulang apa pun yang sudah Diuji. Isi tabel dan perilaku konkurensi belum diuji paralel. Tumpang tindih tanggal tarif dan aturan konversi dicegah di layanan (bukan di database).

Next step spesifik (Fase 6 — Keuangan dan kemitraan):

1. Sesi baru: ikuti protokol 17.4. Minta SATU perintah gabungan: `git status --short`, `php artisan migrate:status`, `php artisan route:list --except-vendor`, lalu bandingkan dengan checkpoint ini (perkiraan: migrasi Fase 3 sampai 5 semuanya Ran, banyak route baru).
2. Mulai Fase 6: baca dulu bagian Keuangan (modul finance, cash ledger, transaction hub), Kemitraan (fund sources, budgets, allocations, partner supports), approval, period closing, dan reversal/adjustment di spesifikasi, beserta tabel terkait dan TBD (ambang approval, kategori transaksi). Ajukan rancangan singkat dan minta persetujuan sebelum membangun.
3. Rancangan awal yang disarankan: buku kas (`cash_ledger_entries`) append-only dengan transaksi kas masuk/keluar bertanggal, kategori, referensi sumber, status, approval, dan reversal; hubungkan penerimaan kas dari `maggot_sales` dan `fish_sales` serta kas keluar dari `bank_payouts` lewat kolom `cash_transaction_id` yang sudah disiapkan (isi balik data lama lewat tindakan terpisah yang beralasan, bukan menimpa); ringkasan rekonsiliasi (saldo nasabah, kredit maggot, stok, kas) sesuai syarat Exit Fase 6.
4. Pertahankan pola yang sudah terbukti: satu pintu penulisan ledger dengan kunci baris, hanya-tambah, reversal beralasan, kunci anti klik ganda, audit setiap aksi, halaman tabel desktop dan kartu ponsel, izin memakai yang sudah ada bila cukup.

Instruksi sesi berikutnya:

- Pemilik ingin progres cepat dan sedikit urusan administratif. Satu langkah utama per balasan; format `YANG HARUS KAMU LAKUKAN SEKARANG:`. Jangan menawarkan uji berlebihan, tetapi berikan daftar uji ringkas setiap paket.
- Pemilik memakai Windows, Laragon, VS Code, terminal Laragon, browser Chrome pada `127.0.0.1:8000`. File diberikan sebagai zip berstruktur folder. Ekstrak dengan: `powershell -NoProfile -Command "Expand-Archive -Force <nama>.zip -DestinationPath ."` dari folder proyek (zip diletakkan di folder proyek `C:\laragon\www\karaksa-waste`). JANGAN pakai `tar -xf` (GNU tar gagal dengan huruf drive) dan JANGAN asumsikan folder Downloads.
- Untuk membaca file proyek: JANGAN minta menyalin dan menempel isi file ke chat (menghabiskan sesi). Minta pemilik mengunggah file/zip: `powershell -NoProfile -Command "Compress-Archive -Force -Path <file1>,<file2> -DestinationPath baca.zip" && explorer /select,baca.zip`, lalu baca dengan Python `zipfile`.
- Perintah interaktif dijalankan sendirian. JANGAN commit sampai proyek mendekati selesai. JANGAN `migrate:fresh`; jangan membuat ulang proyek, database, atau Super Admin. Migrasi yang hanya menambah tabel/kolom aman dan tidak perlu persetujuan khusus; migrasi destruktif wajib persetujuan.
- Checkpoint (update kedua file master) hanya saat sesi mau habis atau pemilik bilang sesi mau habis. Namun pada sesi ini pemilik beberapa kali memilih lanjut meski konteks sudah sangat panjang; pada sesi baru, pantau konteks dan siapkan checkpoint lebih awal.
- Baca file sebelum menimpanya; jangan menebak nama class atau kolom. Setiap teks baru dibungkus `__()` dan masuk ke `lang/id.json` dan `lang/en.json`; verifikasi himpunan kunci kedua file sama. Hanya pakai kelas Tailwind yang sudah muncul di halaman lama agar tidak perlu `npm run build`.
- Pola paket yang dipakai: rancangan singkat dan persetujuan; paket zip berisi migrasi, model, layanan, controller, route, provider, view, terjemahan; satu baris perintah pasang (`Expand-Archive`, `migrate`, `optimize:clear`, `route:list`); daftar uji ringkas; pemilik membalas "lolos" atau mengirim screenshot.

## 17.12 Checkpoint — 17 November 2026 (akhir Sesi 5)

Checkpoint ini MENGGANTIKAN "Next step spesifik" pada 17.11. Isi 17.7 sampai 17.11 tetap berlaku sebagai riwayat. Pemilik menyatakan sesi akan habis.

- Fase: Fase 2 sampai 5 selesai dan Diuji manual (lihat 17.11). Fase 6 — Keuangan dan kemitraan: HANYA RANCANGAN yang diajukan; BELUM disetujui pemilik dan BELUM ada kode, migrasi, atau perubahan apa pun untuk Fase 6.
- Modul aktif: sama dengan 17.11.
- Status keseluruhan: tidak ada perubahan kode sejak 17.11. Database dan file proyek sama dengan yang dicatat di 17.11. Satu-satunya pekerjaan sesudahnya: membaca spesifikasi Fase 6 dan mengajukan rancangan.
- Selesai dan bukti: tidak ada tambahan. Rancangan Fase 6 berstatus Direncanakan (menunggu "setuju" pemilik).
- Sedang dikerjakan: menunggu persetujuan rancangan Fase 6. Tidak ada pekerjaan setengah jadi.
- Belum dikerjakan: seluruh Fase 6 sampai 11 (Keuangan dan kemitraan; Inventaris dan pengadaan; Fitur pendukung; Dashboard, laporan, PWA; Flutter; Final validation), ditambah sisa yang tercatat di 17.11.
- Ditunda/terhambat: sama dengan 17.11.
- File dibuat/diubah: hanya kedua master file (bagian 17.11, 17.12, dan pointer 23 di Prompt). Tidak ada file kode baru.
- Database/migration: tidak ada perubahan sejak 17.11.
- Dependency/configuration: tidak ada.
- Error dan solusi: tidak ada error baru.
- Command dan hasil: tidak ada perintah baru untuk pemilik.
- Tes dan bukti: tidak ada tambahan.
- Git branch/status: `master`; commit terakhir `dc689c4`; seluruh pekerjaan Fase 1 sampai 5 belum di-commit (aturan pemilik: jangan commit sampai mendekati selesai).
- Backup: snapshot Git `dc689c4` saja; belum ada backup database.
- Risiko/TBD: semua TBD 16.2 tetap berlaku, terutama ambang approval nominal, kategori transaksi final, dan penyedia penyimpanan file. Data uji masih ada di database dev (lihat 17.11).

Rancangan Fase 6 yang diajukan (Direncanakan; ajukan ulang singkat dan minta "setuju" di sesi baru sebelum membangun):

Dasar dari spesifikasi: 4.7 (Keuangan terpusat: transaction hub, empat ledger terpisah, setiap transaksi terhubung ke modul sumber dan tidak boleh dimasukkan ulang, kas dan non-kas dibedakan, koreksi lewat reversal/adjustment), 4.8 (Kemitraan: uang masuk buku kas, barang masuk inventaris bukan kas, dana terikat tidak dialihkan otomatis, mutasi sisa dana bukan pendapatan), 5.6 (tutup periode mengunci perubahan normal; buka kembali oleh role berwenang dengan alasan), 6.1 sampai 6.3 (ledger terpisah, contoh perlakuan), tabel 7.2 bagian I (transactions, transaction_groups, cash_accounts, cash_ledger_entries, financial_categories, budgets, budget_allocations, fund_sources, fund_transfers, period_closings, transaction_approvals, transaction_reversals) dan J (partners, partnerships, partner_supports, partner_goods_receipts, partner_fund_usages, partner_reports). Exit Fase 6: kas, kewajiban nasabah, kredit maggot, stok, dan dana mitra dapat direkonsiliasi.

Empat paket:

- F1 — Buku kas inti: rekening kas (seed "Kas Utama"), kategori keuangan (pemasukan dan pengeluaran, termasuk saldo awal), transaction hub (`TRX-tahun-000001`), buku kas hanya-tambah dengan saldo per rekening tidak boleh negatif; transaksi kas manual (pakan, bibit, operasional, pendapatan lain, saldo awal) dibuat Bendahara lalu disetujui orang lain; reversal beralasan; halaman "Menunggu pencatatan kas" untuk penjualan maggot (`maggot_sales`), penjualan lele (`fish_sales`), dan pembayaran penarikan (`bank_payouts`) yang belum terhubung, dengan tombol "Catat ke kas" (pilih rekening) yang mengisi `cash_transaction_id` yang sudah disiapkan; aman dari duplikat; audit setiap aksi.
- F2 — Periode dan rekonsiliasi: tutup dan buka kembali periode bulanan (`period_closings`; buka kembali hanya Super Admin dengan alasan; transaksi bertanggal di periode tertutup ditolak); halaman rekonsiliasi yang menampilkan total kas, kewajiban saldo nasabah (`customer_bank_ledger`), kredit maggot (`customer_maggot_ledger`), stok maggot (`maggot_batch_movements`), dan item yang belum dicatat ke kas.
- F3 — Kemitraan: mitra, kemitraan, dukungan (uang masuk buku kas lewat F1; barang berstatus menunggu karena Inventaris belum ada; jasa sebagai nilai estimasi).
- F4 — Dana dan anggaran: sumber dana dengan syarat keterikatan, anggaran, alokasi, penggunaan dana mitra untuk transaksi kas, mutasi alokasi (bukan pendapatan) dengan persetujuan dan nomor perjanjian.

Empat keputusan default yang diajukan (belum disetujui; pemilik boleh mengubah): (1) semua transaksi kas manual wajib disetujui orang lain karena ambang nominal approval masih TBD; (2) saldo setiap rekening kas tidak boleh negatif; (3) pencatatan ke kas dari modul lain lewat tombol eksplisit, bukan otomatis, sehingga pembayaran lama (data uji) dapat diisi balik tanpa menimpa apa pun; (4) periode tutup bulanan.

Izin: `finance.*` (view, create, edit, submit, approve, reject, reverse, export) dan `partnership.*` (view, create, edit, submit, approve, reject, export) sudah ada di PermissionSeeder; Bendahara memiliki `finance.*`, Petugas Kemitraan memiliki `partnership.*` (tanpa approve/reject), Super Admin semuanya, Admin Operasional `finance.view/export`. Seeder izin tidak perlu diubah.

Next step spesifik:

1. Sesi baru: ikuti protokol 17.4 (satu perintah gabungan: `git status --short`, `php artisan migrate:status`, `php artisan route:list --except-vendor`) dan cocokkan dengan 17.11 dan 17.12.
2. Ringkas ulang rancangan Fase 6 di atas (jangan membaca ulang seluruh spesifikasi bila tidak perlu; bagian yang relevan: 4.7, 4.8, 5.6, 6.1 sampai 6.3, 7.2 bagian I dan J) dan minta pemilik membalas "setuju" atau menyebut perubahan.
3. Setelah "setuju", bangun F1 sebagai satu zip (migrasi, seeder rekening dan kategori, model, layanan satu-pintu buku kas, controller, route, provider, view, terjemahan), satu baris perintah pasang, dan daftar uji ringkas.

Instruksi sesi berikutnya: sama dengan 17.11 (progres cepat, satu langkah per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, zip di folder proyek dengan `Expand-Archive`, jangan salin-tempel isi file, jangan commit dulu, jangan `migrate:fresh`, baca file sebelum menimpa, terjemahan di kedua file lang, hanya kelas Tailwind yang sudah ada). Tambahan: pemilik sering memilih melanjutkan meski konteks sudah sangat panjang; pada sesi baru pantau konteks dan siapkan checkpoint lebih awal, tanpa menunggu diminta.

## 17.13 Checkpoint — 18 sampai 19 November 2026 (Sesi 6)

Checkpoint ini MENGGANTIKAN "Next step spesifik" dan "Instruksi sesi berikutnya" pada 17.12. Isi 17.7 sampai 17.12 tetap berlaku sebagai riwayat. Rancangan Fase 6 pada 17.12 DISETUJUI pemilik ("setuju", 18 November 2026) beserta empat keputusan defaultnya.

- Fase: Fase 6 — Keuangan dan kemitraan. Paket F1, F2, dan F3 selesai dan Diuji manual oleh pemilik (balasan "lolos" pada setiap paket; output command tidak dikirim ke Claude). F4 (dana dan anggaran) Direncanakan, belum ada kode.
- Modul aktif: Finance (baru), Partnership (baru), plus semua modul 17.11.
- Status keseluruhan: buku kas, transaksi kas dengan persetujuan orang lain, tombol "Catat ke kas", rekonsiliasi empat buku, tutup periode bulanan, dan kemitraan (mitra, perjanjian, dukungan) berjalan di web. Exit Fase 6 belum tercapai: "dana mitra dapat direkonsiliasi" menunggu F4.

Selesai dan bukti (uji manual pemilik di browser; bukan tes otomatis; kode hanya diperiksa sintaksnya dengan `php -l` oleh Claude, Laravel tidak dijalankan di lingkungan Claude):

- F1 Buku kas inti — Diuji manual. Rekening "Kas Utama" (`KAS-UTAMA`), kategori keuangan (sistem: PENJ_MAGGOT, PENJ_LELE, PAYOUT_BANK, BANTUAN_MITRA; manual: MASUK_LAIN, OPERASIONAL, KELUAR_LAIN; kategori tambahan dapat dibuat dan dinonaktifkan di tab Rekening dan Kategori), transaction hub `TRX-tahun-000001`, buku kas hanya-tambah `cash_ledger` dengan satu pintu `CashLedger::post` (baris rekening dikunci, sen bilangan bulat, saldo tidak boleh negatif), transaksi manual berstatus pending lalu disetujui orang lain (pembuat tidak bisa menyetujui sendiri), tolak, batalkan, reversal beralasan. Tab "Belum Dicatat ke Kas" dengan tombol "Catat ke kas" untuk `maggot_sale`, `fish_sale`, `bank_payout`, dan (F3) `partner_support`: satu sumber hanya sekali (baris sumber dikunci), langsung berstatus posted, mengisi `cash_transaction_id`. Reversal transaksi kas melepas tautan sumber sehingga dapat dicatat ulang. `SaleManager::reverse` dan `FishSaleManager::reverse` menolak bila penjualan sudah dicatat ke kas.
- F2 Periode dan rekonsiliasi — Diuji manual. Tabel `finance_periods` (YYYY-MM; status closed atau open bila dibuka kembali; snapshot JSON). `PeriodGuard` menolak transaksi manual baru, persetujuan, pencatatan dari sumber, dan reversal bila `occurred_on` jatuh di periode tertutup. Penutupan hanya untuk bulan yang sudah berakhir, tanpa transaksi pending di bulan itu, dan rekonsiliasi bersih; izin `finance.approve`. Buka kembali hanya izin `settings.administer` (Super Admin) dengan alasan. Halaman Rekonsiliasi memeriksa empat buku secara terpisah (kas, saldo rupiah nasabah, kredit maggot, stok maggot): jumlah masuk dikurangi keluar sama dengan saldo baris terakhir, tidak ada saldo negatif, transaksi tercatat sepadan dengan buku kas, dan total pembayaran penarikan sama dengan debit buku besar bertipe `bank_payout`. Kas dikurangi saldo nasabah ditampilkan sebagai informasi saja.
- F3 Kemitraan — Diuji manual. Tabel `partners` (`MTR-tahun-0001`), `partnerships` (`KMT-tahun-0001`), `partner_supports` (`DUK-tahun-000001`). Dukungan berjenis money, goods, atau service. Uang masuk buku kas lewat "Catat ke kas" (kategori BANTUAN_MITRA); barang berstatus "Menunggu inventaris (bukan kas)" karena Inventaris belum ada; jasa hanya nilai estimasi. Pembatalan dukungan beralasan dan diaudit; dukungan yang sudah masuk kas baru dapat dibatalkan setelah transaksi kasnya di-reversal. Bukti saat ini hanya kolom teks "Referensi bukti" (unggah berkas menunggu penyimpanan file).

Sedang dikerjakan: tidak ada.

Belum dikerjakan: F4 — Dana dan anggaran (lihat Next step); Fase 7 sampai 11 (Inventaris dan pengadaan; fitur pendukung; dashboard, laporan, PWA; Flutter; final validation); semua sisa 17.11 (penyimpanan file bukti, akun login nasabah, ekspor, dashboard, laporan).

Ditunda/terhambat: tidak ada penghambat. Ambang nominal approval kas tetap TBD, sehingga semua transaksi manual wajib disetujui orang lain.

File dibuat (semua lewat zip `f1.zip`, `f2.zip`, `f3.zip` yang diekstrak ke folder proyek; sebagian file ditimpa oleh paket berikutnya):

- Modul Finance, `app/Modules/Finance/`: Models (CashAccount, FinanceCategory, CashTransaction, CashLedgerEntry, FinancePeriod); Services (CashLedger, CashLinker, CashTransactionManager, PeriodGuard, PeriodManager, Reconciliation); Http/Controllers (FinanceController, TransactionController, PeriodController); Providers/FinanceServiceProvider; routes.php (prefix `/keuangan`, nama `finance.*`).
- Modul Partnership, `app/Modules/Partnership/`: Models (Partner, Partnership, PartnerSupport); Services/PartnershipManager; Http/Controllers (PartnerController, AgreementController, SupportController); Providers/PartnershipServiceProvider; routes.php (prefix `/kemitraan`, nama `partnership.*`, 15 route).
- Tampilan: `resources/views/finance/` (\_tabs, index, transactions, transaction_create, unrecorded, ledger, settings, periods, reconciliation) dan `resources/views/partnership/` (\_tabs, \_errors, partners, partner_form, partnerships, partnership_form, supports, support_form).
- Migrasi (semua create-table): `2026_11_23_100000_create_cash_accounts_table`, `..._100100_create_finance_categories_table`, `..._100200_create_cash_transactions_table`, `..._100300_create_cash_ledger_table`, `2026_11_24_100000_create_finance_periods_table`, `2026_11_25_100000_create_partners_table`, `..._100100_create_partnerships_table`, `..._100200_create_partner_supports_table`.
- Lainnya: `database/seeders/FinanceSeeder.php` (idempotent, firstOrCreate; sudah dijalankan, ulang setelah F3 untuk BANTUAN_MITRA); `scripts/merge-lang-f1.php` dan `lang-fragments/id.json` dan `en.json` (penggabung teks terjemahan yang hanya menambah kunci; fragmen ditimpa tiap paket, jalankan ulang script setelah paket baru).
- File lama diubah: `bootstrap/providers.php` (FinanceServiceProvider, PartnershipServiceProvider), `resources/views/layouts/app.blade.php` (menu Keuangan dan Kemitraan), `app/Modules/OrganicMaggot/Services/SaleManager.php` dan `app/Modules/Catfish/Services/FishSaleManager.php` (penolakan reversal bila sudah dicatat ke kas). `PermissionSeeder` TIDAK diubah (izin `finance.*` dan `partnership.*` sudah ada).

Database/migration: 8 tabel baru di atas (F1 empat, F2 satu, F3 tiga), semua dijalankan pemilik dengan `php artisan migrate` (tidak ada data lama diubah). Tarif sampah dan rasio konversi maggot tetap kosong (TBD). Tidak ada `migrate:fresh`.

Dependency/configuration: tidak ada perubahan. Tidak ada kelas Tailwind baru (diperiksa dengan membandingkan token kelas terhadap halaman lama).

Error dan solusi: tidak ada error yang dilaporkan pemilik. Koreksi catatan Claude: jumlah route `partnership.*` sebenarnya 15 (Claude sempat menyebut 17 saat menjelaskan F3).

Keputusan teknis default sesi ini (dapat diubah pemilik):

1. Empat keputusan 17.12 disetujui: semua transaksi manual wajib disetujui orang lain; saldo rekening tidak boleh negatif; pencatatan ke kas lewat tombol eksplisit; periode bulanan.
2. Pencatatan dari sumber (penjualan, pembayaran penarikan, dukungan uang) langsung masuk kas tanpa persetujuan kedua, karena sumbernya sudah tercatat di modulnya; maker-checker berlaku untuk transaksi manual.
3. Pembayaran Bank Sampah gagal dicatat bila kas kosong (aturan saldo tidak negatif): isi kas dahulu lewat transaksi manual "Penerimaan lain-lain" atau catat penjualan lebih dulu.
4. Kategori sistem tidak dipakai untuk transaksi manual dan tidak dapat dinonaktifkan.
5. Izin: tolak = `finance.reject`; batal pengajuan = `finance.create`; reversal = `finance.reverse`; tutup periode = `finance.approve`; buka periode = `settings.administer`; ubah kategori = `finance.edit`; batalkan dukungan = `partnership.edit`. Penolakan transaksi mengisi kolom `approved_by` sebagai peninjau.
6. Penguncian periode memakai tanggal transaksi (`occurred_on`); ringkasan periode menghitung transaksi berstatus posted menurut `occurred_on`, bukan saldo; urutan kunci baris: transaksi, sumber, rekening.

Git branch/status: branch `master`, commit terakhir `dc689c4`; pekerjaan Fase 1 sampai 6 (F1 sampai F3) belum di-commit sesuai aturan pemilik. `baca5.zip`, `baca6.zip`, `baca7.zip`, `f1.zip`, `f2.zip`, `f3.zip` ada di folder proyek dan harus dihapus sebelum commit.

Backup: tidak ada backup database. Sebelum commit atau perubahan besar berikutnya, tanyakan pemilik soal cadangan database. `baca6.zip` berisi versi asli empat file lama yang ditimpa F1.

Risiko/TBD: semua TBD 16.2 berlaku. Tidak ada tes otomatis; konkurensi (misalnya menutup periode bersamaan dengan persetujuan transaksi) belum diuji paralel dan penutupan memeriksa transaksi pending tanpa mengunci tabel. Rekonsiliasi belum diuji dengan data yang sengaja tidak cocok. Daftar "Belum Dicatat ke Kas" dibatasi 200 baris per jenis sumber. Persetujuan transaksi kas besar menunggu ambang TBD. Unggah bukti dukungan menunggu penyimpanan file.

Next step spesifik (F4 — Dana dan anggaran):

1. Sesi baru: protokol 17.4 dengan SATU perintah gabungan (`git status --short`, `php artisan migrate:status`, `php artisan route:list --except-vendor`), lalu cocokkan dengan 17.13 (perkiraan: 8 migrasi baru bertanda Ran; route `finance.*` 18 dan `partnership.*` 15).
2. Ringkas rancangan F4 di bawah dan minta pemilik membalas "setuju" atau menyebut perubahan, lalu minta `baca8.zip` berisi `app/Modules/Finance` (Services dan Models), `app/Modules/Partnership` (Models dan Services), `resources/views/finance`, `resources/views/partnership`, dan lang/id.json, lalu bangun F4 sebagai satu zip dengan satu baris perintah pasang dan daftar uji ringkas.
3. Rancangan F4 yang disarankan (belum disetujui): `fund_sources` (sumber dana dari dukungan uang tercatat, syarat keterikatan: terikat atau bebas, nomor perjanjian, apakah sisa boleh dialihkan, tanggal terima), `budgets` (anggaran per modul dan periode), `budget_allocations` (alokasi dana terikat ke modul; sisa dihitung dari alokasi dikurangi penggunaan), `partner_fund_usages` (penggunaan dana untuk transaksi kas keluar, terhubung ke `cash_transactions`, nominal dan tujuan, tidak boleh melebihi sisa alokasi), `fund_transfers` (mutasi sisa alokasi: hanya bila perjanjian mengizinkan, disetujui orang lain, nomor perjanjian dan alasan wajib, bukan pendapatan baru, diaudit). Tambahkan ke Rekonsiliasi pemeriksaan "dana mitra" (total alokasi dikurangi penggunaan sama dengan sisa; total dana terikat tidak melebihi kas dari dukungan). Dana terikat tidak boleh dialihkan otomatis.

Instruksi sesi berikutnya:

- Pertahankan gaya kerja pemilik (progres cepat, satu langkah utama per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, zip berstruktur folder diekstrak dengan `powershell -NoProfile -Command "Expand-Archive -Force <nama>.zip -DestinationPath ."`, minta unggah zip lewat `Compress-Archive` ... `explorer /select,baca.zip`, jangan salin-tempel isi file, jangan commit dulu, jangan `migrate:fresh`, baca file sebelum menimpa, teks baru lewat `__()` dan lang id/en lewat `scripts/merge-lang-f1.php`, hanya kelas Tailwind yang sudah ada).
- Jangan membangun ulang F1 sampai F3. Jangan mengubah migrasi lama. Pola yang terbukti dan harus dipertahankan: satu pintu penulisan ledger dengan kunci baris, hanya-tambah, reversal beralasan, kunci anti klik ganda (`idempotency_key`), audit setiap aksi, kode lewat `code_sequences`, urutan kunci baris yang konsisten, tombol eksplisit untuk menghubungkan antarmodul.
- Pantau konteks dan siapkan checkpoint lebih awal; pemilik sering melanjutkan meski konteks panjang.

## 17.14 Checkpoint — 19 November 2026 (Sesi 6, akhir Fase 6)

Checkpoint ini MENGGANTIKAN "Next step spesifik" dan "Instruksi sesi berikutnya" pada 17.13. Isi 17.7 sampai 17.13 tetap berlaku sebagai riwayat. Rancangan F4 pada 17.13 DISETUJUI pemilik ("ssetuju", 19 November 2026) dengan empat keputusan defaultnya.

- Fase: Fase 6 — Keuangan dan kemitraan SELESAI. Paket F1, F2, F3, dan F4 Diuji manual oleh pemilik (balasan "lolos" pada setiap paket; output command tidak dikirim ke Claude). Exit Fase 6 ("kas, kewajiban nasabah, kredit maggot, stok, dan dana mitra dapat direkonsiliasi") tercapai menurut uji manual pemilik.
- Modul aktif: Finance dan Partnership (F4 menambah dana dan anggaran di modul Finance), plus semua modul 17.11.

Selesai dan bukti (uji manual pemilik di browser; bukan tes otomatis; kode hanya diperiksa sintaksnya dengan `php -l` oleh Claude, Laravel tidak dijalankan di lingkungan Claude):

- F4 Dana dan anggaran — Diuji manual. Tabel `fund_sources` (`DAN-`; dari dukungan uang yang sudah masuk kas berstatus posted; terikat atau bebas; syarat; nomor perjanjian; `transfer_allowed`), `fund_allocations` (`ALK-`; per modul; tidak melebihi dana yang belum dialokasikan), `fund_usages` (`PDN-`; menautkan pengeluaran kas manual berstatus posted; tidak melebihi sisa alokasi), `fund_transfers` (`MUT-`; mutasi sisa antar alokasi pada sumber yang sama; hanya bila dana bebas atau perjanjian mengizinkan; nomor perjanjian wajib untuk dana terikat; alasan wajib; disetujui orang lain; kas tidak berubah; bukan pendapatan), `budgets` (per modul per tahun, unik). Sisa alokasi dihitung (nominal + mutasi masuk disetujui − mutasi keluar disetujui − penggunaan tercatat), tidak disimpan. `FundManager` adalah satu pintu penulisan (baris dikunci; urutan kunci: transaksi kas, sumber, alokasi). Reversal transaksi kas ditolak bila dipakai penggunaan dana aktif atau bila dukungan sumbernya memiliki sumber dana aktif. Rekonsiliasi mendapat pemeriksaan "Dana mitra" (sisa alokasi tidak negatif, alokasi tidak melebihi total sumber, penggunaan sepadan dengan transaksi kas posted, total sumber dana tidak melebihi kas BANTUAN_MITRA posted). Halaman Keuangan mendapat tab "Dana" dengan daftar sumber, rincian (alokasi, penggunaan, mutasi), dan tabel anggaran lawan alokasi per modul. Izin memakai `finance.*` yang sudah ada (buat, setujui, tolak, reversal, ubah anggaran); `PermissionSeeder` tidak diubah.
- Route: 14 route `finance.funds.*` baru; total `finance.*` 32 dan `partnership.*` 15 (Claude sempat menyebut 15 route baru F4; hitungan yang benar adalah 14).
- File F4 baru: `app/Modules/Finance/Models/` (FundSource, FundAllocation, FundUsage, FundTransfer, Budget), `Services/FundManager.php`, `Http/Controllers/FundController.php`, `resources/views/finance/` (funds, fund_create, fund_show), 5 migrasi `2026_11_26_100000` sampai `100400`. File lama diubah: `Services/CashTransactionManager.php`, `Services/Reconciliation.php`, `app/Modules/Finance/routes.php`, `resources/views/finance/_tabs.blade.php`, `resources/views/finance/reconciliation.blade.php`.
- Database: 13 tabel Fase 6 (8 dari 17.13 plus 5 F4), semua dijalankan pemilik. Tidak ada `migrate:fresh`, tidak ada data lama diubah.

Sedang dikerjakan: tidak ada.

Belum dikerjakan: Fase 7 sampai 11 (Inventaris dan pengadaan; fitur pendukung; dashboard, laporan, PWA; Flutter; final validation); sisa 17.11 (penyimpanan file bukti, akun login nasabah, ekspor, dashboard, laporan). Penerimaan barang mitra (`partner_goods_receipts`) menunggu Inventaris; `partner_reports` belum dibuat.

Ditunda/terhambat: tidak ada penghambat. Ambang nominal approval kas tetap TBD (semua transaksi manual wajib disetujui orang lain).

Keputusan teknis default F4 (dapat diubah pemilik): satu dukungan hanya satu sumber dana aktif; mutasi hanya antar alokasi pada sumber yang sama; penggunaan dana hanya menautkan pengeluaran kas manual yang sudah posted (tidak membuat transaksi sendiri); anggaran hanya pembanding informasi, tidak memblokir transaksi.

Git branch/status: branch `master`, commit terakhir `dc689c4`; pekerjaan Fase 1 sampai 6 belum di-commit sesuai aturan pemilik. Zip sisa (`baca5.zip`, `baca6.zip`, `baca7.zip`, `f1.zip`, `f2.zip`, `f3.zip`, `f4.zip`) di folder proyek harus dihapus sebelum commit. Fase 6 selesai: tanyakan pemilik soal backup database dan commit sebelum atau sesudah mulai Fase 7.

Risiko/TBD: semua TBD 16.2 berlaku. Tidak ada tes otomatis; konkurensi (persetujuan mutasi bersamaan dengan penggunaan dana, penutupan periode bersamaan dengan persetujuan) belum diuji paralel. Rekonsiliasi belum diuji dengan data yang sengaja tidak cocok. Unggah bukti menunggu penyimpanan file.

Next step spesifik (Fase 7 — Inventaris dan pengadaan):

1. Sesi baru: protokol 17.4 dengan SATU perintah gabungan (`git status --short`, `php artisan migrate:status`, `php artisan route:list --except-vendor`), lalu cocokkan dengan 17.14 (perkiraan: 13 migrasi Fase 6 bertanda Ran; route `finance.*` 32 dan `partnership.*` 15).
2. Baca spesifikasi Fase 7 (inventory categories/items/locations, movement, stok minimum, opname, peminjaman aset, purchase request/approval/receipt; Exit: pergerakan stok dan pengadaan memiliki jejak lengkap) beserta tabel terkait dan TBD. Hubungkan barang dukungan mitra (status "Menunggu inventaris") dan pengeluaran pengadaan ke kas lewat pola yang ada.
3. Ajukan rancangan singkat dan paket bertahap, minta "setuju" pemilik, lalu minta `baca8.zip` berisi `app/Modules/Inventory`, `app/Modules/Partnership`, `app/Modules/Finance` (Services), `resources/views/inventory` bila ada, dan lang/id.json sebelum membangun.

Instruksi sesi berikutnya:

- Pertahankan gaya kerja pemilik (progres cepat, satu langkah utama per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, zip berstruktur folder diekstrak dengan `powershell -NoProfile -Command "Expand-Archive -Force <nama>.zip -DestinationPath ."`, minta unggah zip lewat `Compress-Archive` ... `explorer /select,baca.zip`, jangan salin-tempel isi file, jangan commit tanpa persetujuan, jangan `migrate:fresh`, baca file sebelum menimpa, teks baru lewat `__()` dan lang id/en lewat `scripts/merge-lang-f1.php`, hanya kelas Tailwind yang sudah ada).
- Jangan membangun ulang Fase 1 sampai 6. Jangan mengubah migrasi lama. Pola yang harus dipertahankan: satu pintu penulisan ledger dengan kunci baris, hanya-tambah, reversal beralasan, kunci anti klik ganda (`idempotency_key`), audit setiap aksi, kode lewat `code_sequences`, urutan kunci baris konsisten, tombol eksplisit untuk menghubungkan antarmodul, maker-checker.
- Pantau konteks dan siapkan checkpoint lebih awal.

## 17.15 Checkpoint — 20 November 2026 (Sesi 6, akhir Fase 7)

Checkpoint ini MENGGANTIKAN "Next step spesifik" dan "Instruksi sesi berikutnya" pada 17.14. Isi 17.7 sampai 17.14 tetap berlaku sebagai riwayat. Rancangan Fase 7 (empat paket I1 sampai I4 dan empat keputusan default) DISETUJUI pemilik ("setuju", 20 November 2026).

- Fase: Fase 7 — Inventaris dan pengadaan SELESAI. Paket I1, I2, I3, dan I4 Diuji manual oleh pemilik (balasan "lolos" pada setiap paket; output command tidak dikirim ke Claude). Exit Fase 7 ("pergerakan stok dan pengadaan memiliki jejak lengkap") tercapai menurut uji manual pemilik.
- Modul aktif: Inventory (kini lengkap untuk persediaan umum), Finance, Partnership, plus semua modul 17.11 dan 17.14.

Selesai dan bukti (uji manual pemilik di browser; bukan tes otomatis; kode hanya diperiksa sintaksnya dengan `php -l` oleh Claude, Laravel tidak dijalankan di lingkungan Claude):

- I1 Barang, stok, dan buku pergerakan — Diuji manual. Tabel `inventory_categories` (INV, OPS, MAG, LEL, SAM dari `InventorySeeder`), `inventory_items` (kode `<KATEGORI>-<tahun>-<nomor>` lewat `code_sequences`, satuan tetap, `min_stock`), `inventory_stocks` (stok per barang per lokasi, unik), `inventory_movements` (hanya-tambah; jenis in, out, transfer, damaged, lost, adjust_in, adjust_out, reversal; `reversal_of` unik; `reference_type`/`reference_id` untuk dokumen sumber). `StockLedger` adalah satu-satunya pintu mengubah stok (baris stok dikunci urut lokasi, hitungan seperseribu satuan, stok tidak pernah negatif, `idempotency_key`, reversal beralasan satu kali per pergerakan; pergerakan bertaut dokumen hanya boleh di-reversal oleh dokumen sumbernya lewat parameter `allowReferenced`). Lokasi memakai tabel `stock_locations` yang sudah ada (tanpa tabel baru); lokasi yang masih berstok tidak dapat dinonaktifkan. Rekonsiliasi mendapat kartu "Persediaan umum".
- I2 Opname dan aset — Diuji manual. `inventory_counts` dan `inventory_count_lines` (`OPN-`; hasil hitung tidak mengubah stok; selisih wajib beralasan dan dihitung terhadap potret stok saat dihitung; disetujui orang lain baru dicatat sebagai pergerakan koreksi; tolak oleh orang lain, batalkan oleh pembuat). `inventory_assets` (`AST-`; kondisi good/fair/damaged; status available/loaned/repair/retired; rusak otomatis masuk perbaikan; retired final) dan `asset_loans` (`PJM-`; peminjam berupa nama teks; estimasi kembali; kondisi sebelum dan sesudah; penanda terlambat). Aset tidak masuk buku stok.
- I3 Pengadaan — Diuji manual. `purchase_requests`, `purchase_request_items`, `purchase_approvals`, `purchases`, `purchase_receipts`, `purchase_receipt_items` (`PRQ-`, `PBL-`, `TRM-`). Alur permintaan, persetujuan orang lain, pembelian, penerimaan (boleh bertahap, tidak melebihi sisa pesanan). Hanya penerimaan yang menambah stok. Pemeriksaan anggaran bersifat informasi (anggaran modul tahun permintaan dari tabel `budgets` F4, permintaan lain yang disetujui, perkiraan, sisa) dan tidak memblokir. Pembelian masuk kas lewat tombol "Catat ke kas" (sumber baru `purchase` di `CashLinker`, kategori sistem `PENGADAAN`, arah keluar); pembelian yang sudah masuk kas tidak dapat dibatalkan sebelum transaksi kasnya di-reversal; penerimaan dapat dibatalkan (stok dikurangi lewat reversal; gagal bila stok sudah terpakai). `ProcurementManager` mengunci permintaan lebih dulu, lalu pembelian, lalu barang dan stok.
- I4 Barang mitra dan pembelian ke dana — Diuji manual. `partner_goods_receipts` (`GRM-`; dukungan barang diterima ke stok lewat tombol eksplisit; boleh bertahap; bukan kas dan bukan pendapatan). Dukungan yang sudah diterima ke stok tidak dapat dibatalkan di Kemitraan sebelum penerimaannya dibatalkan; keterangan alur dukungan barang menjadi menunggu, diterima sebagian, atau sudah masuk stok. `FundManager::recordUsage` dan daftar pilihan di `FundController` kini menerima pengeluaran kas berasal dari pembelian pengadaan (`source_type` null atau `purchase`).
- Izin: `PermissionSeeder` diubah; `admin_operasional` kini memegang `inventory.create`, `inventory.edit`, dan `inventory.approve` (pembuat tetap tidak dapat menyetujui sendiri). `inventory.reverse` hanya Super Admin. Seeder `InventorySeeder`, `PermissionSeeder`, dan `FinanceSeeder` (kategori PENGADAAN) dijalankan pemilik.
- Route: 40 route `inventory.*` (11 di antaranya `inventory.procurement.*`, 3 `inventory.partner_goods.*`); total `finance.*` 32 dan `partnership.*` 15. Catatan koreksi: Claude sempat menyebut 13 route untuk I1; yang benar 14.
- Database: 15 tabel Fase 7 (I1: 4, I2: 4, I3: 6, I4: 1) dalam 11 file migrasi `2026_11_27_*` sampai `2026_11_30_*`; semua dijalankan pemilik. Tidak ada `migrate:fresh`, tidak ada data lama diubah.
- File baru utama: `app/Modules/Inventory/` (Models, Services StockLedger, StockCountManager, AssetManager, ProcurementManager, GoodsReceiptManager; Controllers Item, Movement, Settings, Count, Asset, Procurement, GoodsReceipt; Providers/InventoryServiceProvider; routes.php), `resources/views/inventory/*`. File lama diubah: `bootstrap/providers.php`, `layouts/app.blade.php` (menu Inventaris), `CashLinker`, `CashTransaction` (label sumber), `Reconciliation`, `FundManager`, `FundController`, `PartnerSupport`, `PartnershipManager`, `finance/unrecorded`, `finance/reconciliation`, `partnership/support_form`, `PermissionSeeder`, `FinanceSeeder`.

Sedang dikerjakan: tidak ada.

Belum dikerjakan dari Fase 7 (sengaja, tidak menghalangi exit): batch dan kedaluwarsa, barcode/QR, perkiraan kebutuhan dan saran pembelian otomatis, peminjam aset berupa akun pengguna (kini nama teks), kategori SAM belum terhubung otomatis ke hasil pemilahan (hanya pergerakan manual), tautan pembelian ke dana hanya lewat "Pakai dana" di Keuangan.

Belum dikerjakan secara keseluruhan: Fase 8 sampai 11 (fitur pendukung; dashboard, laporan, PWA; Flutter; final validation); sisa 17.11 (penyimpanan file bukti, akun login nasabah, ekspor, dashboard, laporan); pengelolaan produk maggot lewat tampilan; `partner_reports` belum dibuat.

Ditunda/terhambat: tidak ada penghambat. Ambang nominal approval (kas dan pengadaan) tetap TBD: semua transaksi manual kas, opname, dan permintaan pengadaan wajib disetujui orang lain.

Git branch/status: branch `master`, commit terakhir `dc689c4`; pekerjaan Fase 1 sampai 7 belum di-commit sesuai aturan pemilik. Zip sisa (`baca5.zip` sampai `baca8.zip`, `f1.zip` sampai `f4.zip`, `i1.zip` sampai `i4.zip`) di folder proyek harus dihapus sebelum commit. Tanyakan pemilik soal backup database dan commit sebelum atau sesudah Fase 8.

Risiko/TBD: semua TBD 16.2 berlaku. Tidak ada tes otomatis; konkurensi (persetujuan bersamaan, penerimaan bersamaan dengan pembatalan pembelian, opname bersamaan dengan pergerakan) belum diuji paralel. Rekonsiliasi belum diuji dengan data yang sengaja tidak cocok. Unggah bukti menunggu penyimpanan file (Fase 8).

Next step spesifik (Fase 8 — Fitur pendukung):

1. Sesi baru: protokol 17.4 dengan SATU perintah gabungan (`git status --short`, `php artisan migrate:status`, `php artisan route:list --except-vendor`), lalu cocokkan dengan 17.15 (perkiraan: 11 migrasi Fase 7 bertanda Ran; route `inventory.*` 40, `finance.*` 32, `partnership.*` 15).
2. Baca spesifikasi Fase 8 (arsip digital, log operasional harian, pengaduan, pengumuman, pusat bantuan, evaluasi dan rating, peta fasilitas, notifikasi dan pencarian global; Exit: fitur pendukung terhubung RBAC dan audit) beserta tabel dan TBD terkait. Penyimpanan file bukti (arsip digital) bergantung keputusan penyedia file dan ukuran unggah (TBD): tanyakan pemilik sebelum membangunnya. Pencarian global dan notifikasi topbar sudah digeser ke Fase 8 (lihat 17.x Fase 1).
3. Ajukan rancangan singkat dan paket bertahap, minta "setuju" pemilik, lalu minta `baca9.zip` berisi file yang akan ditimpa (layout, ServiceProvider modul yang ada, lang/id.json) sebelum membangun.

Instruksi sesi berikutnya:

- Pertahankan gaya kerja pemilik (progres cepat, satu langkah utama per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, zip berstruktur folder diekstrak dengan `powershell -NoProfile -Command "Expand-Archive -Force <nama>.zip -DestinationPath ."`, minta unggah zip lewat `Compress-Archive` ... `explorer /select,baca.zip` (abaikan folder yang belum ada), jangan salin-tempel isi file, jangan commit tanpa persetujuan, jangan `migrate:fresh`, baca file sebelum menimpa, teks baru lewat `__()` dan lang id/en lewat `scripts/merge-lang-f1.php` (hanya menambah kunci yang belum ada), hanya kelas Tailwind yang sudah ada).
- Jangan membangun ulang Fase 1 sampai 7. Jangan mengubah migrasi lama. Pola yang harus dipertahankan: satu pintu penulisan ledger dengan kunci baris, hanya-tambah, reversal beralasan, kunci anti klik ganda (`idempotency_key`), audit setiap aksi, kode lewat `code_sequences`, urutan kunci baris konsisten, tombol eksplisit untuk menghubungkan antarmodul, maker-checker.
- Pantau konteks dan siapkan checkpoint lebih awal.

## 17.16 Checkpoint — 21 sampai 23 November 2026 (Sesi 6, akhir Fase 8)

Checkpoint ini MENGGANTIKAN "Next step spesifik" dan "Instruksi sesi berikutnya" pada 17.15. Isi 17.7 sampai 17.15 tetap berlaku sebagai riwayat. Keputusan pemilik untuk Fase 8: file arsip dan lampiran disimpan di disk server privat (hanya diunduh lewat controller yang mengecek izin; abstraksi Storage Laravel, disk `archive`, variabel `ARCHIVE_DISK`), batas satu file 10 MB. Akun login nasabah belum ada, jadi fitur yang menyangkut nasabah (pengaduan, ulasan) dicatat petugas atas nama nasabah sampai portal nasabah dibuat.

- Fase: Fase 8 — Fitur pendukung SELESAI. Paket S1, S2, S3, S3b, S4a, dan S4b Diuji manual oleh pemilik (balasan "lolos" pada setiap paket; output command tidak dikirim ke Claude). Beberapa balasan "lolos" tidak menyebut paketnya; Claude menganggapnya untuk paket terakhir yang dikirim dan memberi tahu pemilik, tanpa koreksi dari pemilik.
- Modul baru: Archive, Operations, Tickets, Help, Facilities, Reviews, Notifications, Search (semua di `app/Modules/<Modul>` dengan ServiceProvider terdaftar di `bootstrap/providers.php`).

Selesai dan bukti (uji manual pemilik di browser; bukan tes otomatis; kode hanya diperiksa dengan `php -l`, Laravel tidak dijalankan di lingkungan Claude):

- S1 Arsip digital — Diuji manual. Tabel `document_categories` (6 kategori dari `ArchiveSeeder`), `documents` (kode `DOC-<tahun>-<nomor>`), `document_versions` (hanya-tambah), `document_links` (tautan ke mitra, kemitraan, permintaan pengadaan, pembelian, transaksi kas), `document_access_logs`. `DocumentManager` satu pintu (buat, versi baru, ubah rincian, arsipkan, pulihkan, tautkan). Nama penyimpanan acak, checksum SHA-256 (file kembar ditolak), ekstensi dan MIME diperiksa (pdf, doc, docx, xls, xlsx, csv, jpg, jpeg, png, webp), `config/archive.php`. `DocumentFileSender` satu-satunya jalur keluaran file (unduh dan tampil, tercatat di log akses). Route: 16 `archive.*`. Izin `documents.*`.
- S2 Log harian dan pengumuman — Diuji manual. Tabel `operational_logs` (`LOG-`), `operational_log_attachments`, `announcement_categories` (4 dari `OperationsSeeder`), `announcements`, `announcement_attachments`, `announcement_reads`. Lampiran disimpan sebagai dokumen arsip lewat `AttachmentUploader` (kategori OPS/LNN/TKT/HLP dibuat otomatis); unduhan lewat route induknya dengan cek izin induk. Log milik sendiri dapat diubah 24 jam. Fase pengumuman (draf, terjadwal, tayang, kedaluwarsa, ditarik) dihitung dari waktu, tanpa cron. Route: 10 `oplog.*`, 15 `announcements.*`.
- S3 Tiket pengaduan — Diuji manual. Tabel `tickets` (`TKT-`), `ticket_messages` (catatan internal), `ticket_attachments`, `ticket_status_histories`. Status baru, diproses, menunggu_informasi, selesai, ditolak; alur lewat `Ticket::transitions()`; buka kembali beralasan; visibilitas `scopeVisibleTo` (pengelola melihat semua, lainnya hanya yang ditugaskan, dibuatnya, atau modul yang boleh dilihatnya). `PermissionSeeder` diubah (tickets.view/create/edit untuk petugas modul). Route: 11 `tickets.*`.
- S3b Pusat bantuan — Diuji manual. Tabel `help_categories`, `help_articles`, `help_article_steps`, `help_tutorial_progress`, `ticket_help_articles`; `HelpSeeder`; panduan per role, tutorial langkah demi langkah dengan kemajuan, tur penggunaan pertama (kunci sesi `help_tour`), panduan terkait pada tiket. Route: 15 `help.*` dan 2 `tickets.guides.*`.
- S4a Peta fasilitas dan evaluasi layanan — Diuji manual. Tabel untuk lokasi fasilitas dan ulasan layanan (migrasi `2026_12_05_*`). Peta memakai iframe OpenStreetMap tanpa pustaka JS. Ulasan hanya untuk nasabah yang punya intake terkonfirmasi, satu ulasan per intake, satu per nasabah dan kategori per 7 hari; menyembunyikan beralasan dan tindak lanjut. Izin `reviews.create` untuk admin_operasional dan petugas_bank_sampah. Route: 6 `facilities.*`, 7 `reviews.*`.
- S4b Notifikasi dan pencarian global — Diuji manual. Tabel `user_notifications`, `notification_preferences`, `notification_delivery_logs`, `search_histories` (migrasi `2026_12_06_100000`). `Notifier` satu pintu (ke pengguna, izin, atau role; Kritis selalu terkirim, preferensi per modul meredam sisanya dan tercatat sebagai dimatikan; notifikasi belum dibaca dengan `group_key` sama digabung; `available_at` dan `expires_at` tanpa cron; semua galat dilaporkan tanpa menggagalkan proses bisnis; hanya tautan relatif yang dibuka). Pemicu dipasang setelah transaksi selesai di `TicketManager` (tiket baru, penugasan, balasan, perubahan status), `AnnouncementManager` (terbit dan terbit ulang, tarik kembali notifikasi), dan `ReviewManager` (nilai 2 atau kurang). Lonceng dan kolom cari di topbar layout. `SearchService` mengikuti izin tiap modul (pengaduan, arsip, pengumuman, log harian, bantuan, fasilitas, barang, nasabah, mitra), minimal 2 huruf, filter kategori dan tanggal, saran otomatis, riwayat 10 terakhir. Route: 9 `notifications.*`, 3 `search.*`.
- Pola yang dipertahankan: satu pintu per modul, audit setiap aksi, kode lewat `code_sequences`, `lockForUpdate` di dalam `DB::transaction`, otorisasi per catatan di model, teks baru lewat `__()` dengan fragmen `lang-fragments/` dan `scripts/merge-lang-f1.php`.

Sedang dikerjakan: tidak ada.

Belum dikerjakan dari Fase 8 (sengaja, tidak menghalangi exit): notifikasi dari keuangan, inventaris, dan penarikan bank sampah (menunggu file terbaru modul itu dari pemilik; `Notifier` sudah siap), tooltip pusat bantuan (digeser ke Fase 9), kanal notifikasi selain dalam aplikasi, portal nasabah (pengaduan dan ulasan masih dicatat petugas).

Belum dikerjakan secara keseluruhan: Fase 9 sampai 11 (dashboard, laporan, PWA; Flutter; final validation); akun login nasabah; ekspor; pengelolaan produk maggot lewat tampilan; `partner_reports`.

Ditunda/terhambat: tidak ada penghambat. Ambang nominal approval tetap TBD.

Git branch/status: branch `master`, commit terakhir `dc689c4`; pekerjaan Fase 1 sampai 8 belum di-commit sesuai aturan pemilik (jangan commit tanpa persetujuan eksplisit; atribusi commit mengikuti pengingat sistem). Zip sisa (`baca5.zip` sampai `baca9.zip`, `f1.zip` sampai `f4.zip`, `i1.zip` sampai `i4.zip`, `s1.zip`, `s2.zip`, `s3.zip`, `s3b.zip`, `s4a.zip`, `s4b.zip`) di folder proyek harus dihapus sebelum commit. Tanyakan pemilik soal backup database dan commit.

Risiko/TBD: semua TBD 16.2 berlaku. Tidak ada tes otomatis; konkurensi belum diuji paralel; pencarian memakai LIKE (cukup untuk data saat ini, perlu dipantau bila data besar).

Next step spesifik (Fase 9 — Dashboard, laporan, PWA):

1. Sesi baru: protokol 17.4 dengan satu perintah gabungan, cocokkan dengan 17.16 (perkiraan route: `archive.*` 16, `oplog.*` 10, `announcements.*` 15, `tickets.*` 11 dan `tickets.guides.*` 2, `help.*` 15, `facilities.*` 6, `reviews.*` 7, `notifications.*` 9, `search.*` 3).
2. Baca spesifikasi Fase 9 (bagian 12 dan roadmap), ajukan rancangan paket dan minta "setuju" pemilik. Minta file terbaru modul keuangan, inventaris, dan bank sampah untuk memasang notifikasi yang tertunda, plus layout terbaru bila ada perubahan.
3. Tanyakan backup database dan commit sebelum atau sesudah Fase 9.

Instruksi sesi berikutnya: sama dengan 17.15 (gaya kerja pemilik, satu langkah utama per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, zip diekstrak dengan `Expand-Archive`, jangan commit tanpa persetujuan, jangan `migrate:fresh`, baca file sebelum menimpa). Jangan membangun ulang Fase 1 sampai 8.

## 17.17 Checkpoint — 23 sampai 24 November 2026 (Sesi 6, akhir Fase 9)

Checkpoint ini MENGGANTIKAN "Next step spesifik" pada 17.16. Isi 17.7 sampai 17.16 tetap berlaku sebagai riwayat. Keputusan pemilik: ekspor laporan memakai paket Composer `barryvdh/laravel-dompdf` (PDF) dan `phpoffice/phpspreadsheet` (.xlsx), ditambah CSV tanpa paket.

- Fase: Fase 9 — Dashboard, laporan, PWA SELESAI dikerjakan. Paket D1, D2, dan D3 Diuji manual oleh pemilik ("lolos"). Paket D4 sudah dikirim dan pemilik sudah mencobanya sebagian (masuk ke aplikasi dan memakai Pusat Bantuan), tetapi konfirmasi "lolos" untuk D4 belum eksplisit; tandai Diuji manual hanya setelah pemilik menyatakannya. Beberapa balasan "lolos" tidak menyebut paketnya dan dianggap untuk paket terakhir yang dikirim; Claude memberi tahu pemilik tanpa koreksi balik.
- Modul baru: Dashboard dan Reports (`app/Modules/<Modul>`); Reports terdaftar di `bootstrap/providers.php`.

Selesai dan bukti (uji manual pemilik di browser; bukan tes otomatis; kode hanya diperiksa dengan `php -l`, Laravel tidak dijalankan di lingkungan Claude):

- D1 Dashboard per role — Diuji manual. `DashboardService` menyusun widget dari izin pengguna (kartu ringkasan, daftar "Perlu tindakan", grafik batang CSS sampah 7 hari dan kas masuk lawan keluar 6 bulan, stok menipis, notifikasi belum dibaca, aktivitas terbaru: semua orang bila punya `audit.view`, selain itu hanya miliknya). Route `dashboard` kini ke `DashboardController`. Notifikasi yang tertunda dari Fase 8 dipasang dengan membungkus method di `WithdrawalManager` (request/approve/reject/pay), `CashTransactionManager` (request/approve/reject), `ProcurementManager` (createRequest/approve/reject), dan `StockCountManager` (create/approve/reject): method asli diganti nama menjadi `perform<Nama>` dan notifikasi dikirim setelah transaksi selesai; permintaan baru hanya memberi tahu bila `wasRecentlyCreated`. Belum ada notifikasi stok menipis (hanya tampil di dashboard).
- D2 Laporan operasional — Diuji manual. `ReportBuilder` (satu pintu data untuk layar dan ekspor), `ReportExporter` (CSV dengan BOM dan pencegahan rumus, XLSX satu sheet per tabel, PDF DomPDF berkop KARAKSA WASTE), `ReportController`. Filter dari/sampai/kelompok (hari, minggu, bulan, tahun), rentang maksimal 5 tahun. Laporan: pemilahan, bank sampah, maggot, lele, residu. Izin: `reports.view` ditambah izin lihat modul bersangkutan; unduh butuh `reports.export` (dimiliki admin_operasional dan bendahara; petugas_kemitraan hanya `reports.view`; operator modul belum punya `reports.view`). Unduhan dicatat audit `report.exported`. Bila paket ekspor belum terpasang, tombolnya tampil "belum tersedia". Route: 3 `reports.*`. Menu "Laporan" di layout.
- D3 Laporan keuangan dan lainnya — Diuji manual. Menambah laporan keuangan (kas masuk/keluar/selisih per periode, per kategori, saldo rekening per tanggal akhir), kemitraan (dukungan per mitra dan modul), dana mitra (dana terikat per sumber dan mitra, alokasi/pemakaian/sisa per modul termasuk transfer disetujui, pemakaian per periode), inventaris (stok saat ini, pergerakan, pembelian), dan log audit (ringkasan, tanpa isi detail). Tidak ada route baru.
- D4 PWA, tooltip, bantuan kontekstual — dikirim; lihat status di atas. `public/manifest.webmanifest`, ikon, `public/sw.js` (hanya cache berkas statis `/build/` dan `/icons/`, halaman offline `public/offline.html`, navigasi selalu ke jaringan, tidak ada cache halaman atau data, tidak ada transaksi offline), tombol "Pasang aplikasi", ikon "?" di topbar menuju Pusat Bantuan dengan pencarian sesuai halaman, komponen `<x-help-tip>` (dipakai di dashboard, laporan, preferensi notifikasi). Warna tema `#15803d` adalah tebakan Claude; ganti di manifest dan layout bila berbeda dari warna merek. Service worker hanya jalan di localhost atau HTTPS.
- Temuan lingkungan: kode verifikasi 2FA di lokal ada di `storage/logs/laravel.log` (`MAIL_MAILER=log`, entri terbaru di bagian bawah; email dikirim tidak sungguhan). Editor yang menyimpan buffer log lama dapat menimpa log; jangan simpan. Untuk produksi pasang SMTP sungguhan (Fase 11).
- Pola yang dipertahankan: satu pintu per modul, audit tiap aksi, notifikasi setelah transaksi dan tidak boleh menggagalkan proses bisnis, teks baru lewat `__()` dengan fragmen `lang-fragments/` dan `scripts/merge-lang-f1.php`.

Sedang dikerjakan: tidak ada.

Belum dikerjakan dari Fase 9 (sengaja): perapian tampilan HP per halaman (menunggu pemilik menyebut halaman yang rusak), tooltip pada form modul lama, notifikasi stok menipis, laporan untuk operator modul (butuh keputusan izin), laporan terjadwal dan ekspor besar (queue).

Belum dikerjakan secara keseluruhan: Fase 10 (Flutter) dan Fase 11 (validasi akhir); akun login nasabah dan portal nasabah; pengelolaan produk maggot lewat tampilan; `partner_reports`.

Ditunda/terhambat: tidak ada penghambat. Ambang nominal approval tetap TBD.

Git branch/status: branch `master`, commit terakhir `dc689c4`; pekerjaan Fase 1 sampai 9 belum di-commit sesuai aturan pemilik (jangan commit tanpa persetujuan eksplisit; atribusi commit mengikuti pengingat sistem). Zip sisa di folder proyek (`baca5` sampai `baca10`, `f1` sampai `f4`, `i1` sampai `i4`, `s1`, `s2`, `s3`, `s3b`, `s4a`, `s4b`, `d1` sampai `d4`) dihapus sebelum commit. Tanyakan pemilik soal backup database dan commit.

Risiko/TBD: semua TBD 16.2 berlaku. Tidak ada tes otomatis; konkurensi belum diuji paralel; laporan dan pencarian memakai query langsung (cukup untuk data saat ini, pantau bila data besar); kolom dan nilai status di laporan diambil dari migrasi yang dibaca Claude (baca10) dan belum diverifikasi terhadap data besar.

Next step spesifik (Fase 10 — Flutter):

1. Sesi baru: protokol 17.4 dengan satu perintah gabungan, cocokkan dengan 17.17 (perkiraan route baru Fase 9: `dashboard` 1, `reports.*` 3).
2. Konfirmasi status D4 dari pemilik, lalu baca spesifikasi Fase 10 (bagian roadmap dan API/mobile), tanyakan apakah SDK Flutter sudah terpasang di komputer pemilik dan perangkat uji (emulator atau HP), dan ajukan rancangan paket Fase 10 untuk disetujui. Jelaskan bahwa Claude tidak bisa menjalankan Flutter di lingkungannya sehingga pemilik yang menguji.
3. Tanyakan backup database dan commit sebelum atau sesudah Fase 10.

Instruksi sesi berikutnya: sama dengan 17.15 dan 17.16 (satu langkah utama per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, terminal pemilik cmd sehingga perintah PowerShell dibungkus `powershell -NoProfile -Command`, ekstrak zip dengan `Expand-Archive`, jangan commit tanpa persetujuan, jangan `migrate:fresh`, baca file sebelum menimpa). Jangan membangun ulang Fase 1 sampai 9.

## 17.18 Checkpoint — 24 sampai 25 November 2026 (Sesi 6, akhir Fase 10)

Checkpoint ini MENGGANTIKAN "Next step spesifik" pada 17.17. Isi 17.7 sampai 17.17 tetap berlaku sebagai riwayat.

- Fase: Fase 10 — Flutter Android SELESAI untuk cakupan yang disepakati pemilik: masuk (dengan 2FA), dashboard, notifikasi, ganti password, pengaturan tampilan. Paket A1 sampai A5 Diuji manual oleh pemilik ("lolos") di HP Android sendiri (POCO X6 Pro 5G, kode model 2311DRK48G, Android 16) dan di PC. Alur lapangan dan persetujuan lewat HP TIDAK dibangun (ditunda ke Fase 10b bila pemilik meminta). Status D4 (Fase 9) tetap belum eksplisit "lolos"; tampilannya terlihat berjalan di screenshot pemilik (tombol "Pasang aplikasi", ikon bantuan, tooltip).
- Lokasi proyek Flutter: `C:\laragon\www\karaksa-waste\mobile` (di dalam repo Laravel, project `karaksa_waste`, applicationId `id.karaksa.karaksa_waste`, hanya platform Android). Toolchain pemilik: Flutter 3.50.1, Dart 3.14.0 (Visual Studio tidak dipakai). Dependensi tambahan hanya `http`, `flutter_secure_storage`, `shared_preferences` (ditambah lewat `flutter pub add`; tanpa paket state management, tanpa paket grafik, tanpa `intl`).

Selesai dan bukti (uji manual pemilik; kode Flutter ditulis tanpa bisa dijalankan di lingkungan Claude; `flutter analyze` tanpa error, `flutter test` 24 tes lolos, build APK rilis berhasil dan terpasang di HP):

- A1 API Laravel (paket `a1`): `GET /api/v1/dashboard` (isi sama dengan web lewat `DashboardService`, tanpa tautan web) dan notifikasi `GET /api/v1/notifications` (filter `category`, `priority`, `state` read|unread, `per_page` 5 sampai 50), `GET /notifications/unread-count`, `POST /notifications/read-all` (opsional `category`), `GET|PUT /notifications/preferences` (PUT: `categories` = kode yang aktif), `POST /notifications/{id}/read`. Izin `notifications.view` (403 `forbidden`; 404 `not_found` untuk milik orang lain). Middleware `ApiLocale` (bahasa dari `Accept-Language` id/en, selain itu bahasa pengguna). Grup API v1: `api.access`, `throttle:120,1`, `ApiLocale`. Skrip uji `scripts/api-smoke.ps1` (login, 2FA, /me, dashboard id/en, notifikasi, preferensi, token palsu, logout) lolos 13 langkah. Total 14 route `api.v1.*` (auth login/logout/password/two-factor/two-factor.resend, me, ping, dashboard, 6 notifikasi).
- Kontrak API yang dipakai aplikasi: amplop sukses `{success,message,data}`, gagal `{success:false,message,code,errors}`; kode galat `invalid_credentials` 401, `unauthenticated` 401, `two_factor_required` 403, `password_change_required` 403 (hanya `/auth/password` yang dikecualikan), `too_many_attempts` 429 dengan `Retry-After`, `two_factor_invalid|expired|locked` 422, `not_found`, `forbidden`. Token login berlaku 7 hari; token sementara 2FA berkemampuan `two-factor` berlaku 10 menit. Perhatikan: `GET /me` juga diblokir 403 `password_change_required` bila akun wajib ganti password, sehingga aplikasi menampilkan layar ganti password wajib tanpa profil.
- A2 kerangka Flutter: `lib/core/{api,config,i18n,models,state,storage,ui,util}` dan `lib/features/{auth,dashboard,home,notifications,settings}`. `ApiClient` tunggal (amplop, Bearer, `Accept-Language`, timeout 20 detik, galat diseragamkan jadi `ApiException` dengan `kind` network/timeout/badResponse/server/unauthorized/forbidden/twoFactorRequired/passwordChangeRequired/notFound/validation/rateLimited), token di penyimpanan aman Android, alamat server/tema/bahasa di preferensi. Terjemahan: kunci = teks Indonesia, `lib/core/i18n/en.dart` (teks tanpa terjemahan tampil apa adanya). Sesi berakhir (401 dengan token) memanggil `AppState.handleUnauthorized` lalu layar masuk dengan pesan; navigator ditutup ke akar saat keluar.
- A3 login + dashboard: layar masuk dua tahap (kredensial, kode 6 digit dengan kirim ulang jeda 30 detik), `SignedInGate` (muat profil, ganti password wajib bila diminta server), dashboard sesuai izin (tugas, kartu, grafik batang tanpa paket, stok menipis, aktivitas), pengaturan (profil, tema Sistem/Terang/Gelap, bahasa Indonesia/English, ganti password, keluar). Alamat server diubah dari ikon server di layar masuk; mengubah alamat saat masuk akan mengeluarkan sesi.
- A4 notifikasi: lonceng di beranda dengan angka belum dibaca (disegarkan tiap 60 detik saat aktif dan saat aplikasi kembali dibuka), daftar dengan paginasi tak terbatas (20 per halaman), filter status/kategori/prioritas, lembar rincian (tautan web tidak dibuka; ditulis "Rincian lengkap tersedia di aplikasi web"), tandai dibaca, tandai semua dibaca, preferensi per kategori (prioritas Kritis selalu dikirim). Skrip `scripts/seed-test-notifications.php` (dijalankan dengan `php artisan tinker scripts/seed-test-notifications.php`) membuat 27 notifikasi contoh berjudul "[UJI]" untuk akun `elrafdinata@gmail.com`; boleh dihapus sebelum commit.
- A5 pemaketan: ikon aplikasi memakai logo "KARAKSA Kelompok 30" milik pemilik (lencana lingkaran, ikon adaptif Android 8+ dengan latar `#F5F2E9` dan ikon lama untuk Android lama), `build-apk.cmd` (analyze `--no-fatal-infos`, test, `flutter build apk --release --split-per-abi`), `PANDUAN_ANDROID.md` (cara build/pasang, alamat server, 17 butir uji di HP, keterbatasan). APK ditandatangani kunci debug bawaan Flutter (cukup untuk HP sendiri; kunci rilis dibuat di Fase 11 bila APK dibagikan).
- Temuan lingkungan: HP tidak bisa membuka `karaksa-waste.test`; pakai `php artisan serve --host=0.0.0.0` dan alamat `http://IP_PC:8000` di Wi-Fi yang sama (IP PC bisa berubah). Aplikasi mengizinkan HTTP biasa (`usesCleartextTraffic="true"` di `android/app/src/main/AndroidManifest.xml`) hanya untuk pengembangan; produksi wajib HTTPS lalu matikan izin itu. `flutter install --release` gagal bila APK dibuat per arsitektur (mencari `app-release.apk`): pakai `flutter install --use-application-binary=build\app\outputs\flutter-apk\app-arm64-v8a-release.apk -d <ID_HP>` atau salin APK ke HP. Flutter 3.50 menandai `package:flutter/material.dart` deprecated (anjuran `package:material_ui/material_ui.dart`); hanya info, belum dimigrasi (migrasi dibuat paket terpisah bila diminta). Kesalahan awal skrip uji: variabel `$login` menimpa parameter `-Login` (PowerShell tidak peka huruf besar-kecil) sudah diperbaiki.
- Keterbatasan yang diketahui: tidak ada push notification (angka lonceng disegarkan saat aplikasi aktif), tidak ada mode offline, alur lapangan/persetujuan belum ada di aplikasi, widget bawaan sistem berbahasa Inggris, tautan notifikasi tidak membuka halaman web.

Sedang dikerjakan: tidak ada.

Belum dikerjakan secara keseluruhan: Fase 11 (validasi akhir); Fase 10b (alur lapangan dan persetujuan di aplikasi, upload file, bila diminta); akun login nasabah dan portal nasabah; perapian tampilan HP per halaman web; tooltip di form modul lama; notifikasi stok menipis; laporan untuk operator modul; pengelolaan produk maggot lewat tampilan; `partner_reports`.

Ditunda/terhambat: tidak ada penghambat. Ambang nominal approval tetap TBD. SMTP sungguhan dan HTTPS produksi dibutuhkan sebelum dipakai nyata.

Git branch/status: branch `master`, commit terakhir `dc689c4`; pekerjaan Fase 1 sampai 10 belum di-commit sesuai aturan pemilik (jangan commit tanpa persetujuan eksplisit; atribusi commit mengikuti pengingat sistem). Zip sisa di folder proyek (`baca5` sampai `baca10`, `f1` sampai `f4`, `i1` sampai `i4`, `s1`, `s2`, `s3`, `s3b`, `s4a`, `s4b`, `d1` sampai `d4`, `a1`, serta `a2` sampai `a5` di folder `mobile`) dan skrip contoh `scripts/seed-test-notifications.php` dihapus sebelum commit. Tambahkan pemeriksaan `mobile/.gitignore` (dibuat `flutter create`) agar folder `build/` tidak ikut commit. Tanyakan pemilik soal backup database dan commit.

Risiko/TBD: semua TBD 16.2 berlaku. Tes otomatis hanya ada di sisi Flutter (24 tes untuk klien API, model, dan layanan; tanpa tes widget/instrumentasi); sisi Laravel belum punya tes otomatis; konkurensi belum diuji paralel; kunci rilis Android belum dibuat; jangan menyimpan password ke riwayat perintah saat menjalankan `api-smoke.ps1`.

Next step spesifik (Fase 11 — validasi akhir):

1. Sesi baru: protokol 17.4 dengan satu perintah gabungan, cocokkan dengan 17.18 (route `api.v1.*` berjumlah 14).
2. Konfirmasi status D4 dari pemilik, lalu tanyakan keputusan: backup database (sekarang), commit (kapan, dengan persetujuan), apakah Fase 10b (alur lapangan di aplikasi) diminta, dan target produksi (domain/HTTPS, SMTP).
3. Susun rencana validasi Fase 11 dalam paket kecil (setiap paket menghasilkan temuan yang bisa diuji pemilik): tes otomatis Laravel untuk pintu kritis (saldo/ledger, approval, otorisasi API), uji keamanan/otorisasi per role, uji performa dasar, uji backup/restore, UAT dengan calon operator, regresi. Minta "setuju" pemilik sebelum membangun.

Instruksi sesi berikutnya: sama dengan 17.15 sampai 17.17 (satu langkah utama per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, terminal pemilik cmd sehingga perintah PowerShell dibungkus `powershell -NoProfile -Command`, ekstrak zip dengan `Expand-Archive`, jangan commit tanpa persetujuan, jangan `migrate:fresh`, baca file sebelum menimpa). Jangan membangun ulang Fase 1 sampai 10.

## 17.19 Checkpoint — 26 sampai 28 November 2026 (Sesi 6, Fase 11 validasi akhir)

Checkpoint ini MENGGANTIKAN "Next step spesifik" pada 17.18. Isi 17.7 sampai 17.18 tetap berlaku sebagai riwayat.

- Fase: Fase 11 — validasi akhir. Rencana lima paket disetujui pemilik. Keputusan pemilik: D4 lolos (Fase 9 lengkap); commit hanya setelah semua selesai dan dengan persetujuan eksplisit; Fase 10b (alur lapangan di HP) TIDAK diperlukan; target produksi (domain/HTTPS/SMTP) belum ada; pertanyaan soal backup database sebelum commit belum dijawab.
- V1 cadangan dan pulihkan (Diuji pemilik, lolos): `scripts/_db.ps1`, `scripts/backup.ps1` (mysqldump, arsip file privat, env.backup, manifest.json dengan SHA256 dan jumlah baris, ke `storage\backups\<waktu>\`), `scripts/restore-test.ps1` (memuat ke database sementara `<db>_restore_test`, membandingkan jumlah baris, lalu membuangnya), `docs/BACKUP_RESTORE.md`.
- V2 tes otomatis Laravel (Diuji pemilik, lolos): database khusus `karaksa_waste_test` (dibuat pemilik); `phpunit.xml` memaksa MySQL `karaksa_waste_test`, cache/sesi array, mail array; `tests/TestCase.php` memakai RefreshDatabase dan MENGHENTIKAN tes sebelum tabel dibangun bila database bukan MySQL atau namanya tidak berakhiran `_test`; trait `tests/Concerns/CreatesUsers.php` (seed izin, pengguna per role). Tes: `Finance/CashLedgerTest`, `Finance/CashTransactionFlowTest` (maker-checker, idempotensi, reversal, periode tertutup, audit), `WasteBank/BankLedgerTest`, `Security/RoleAuthorizationTest` (10 role pada 5 halaman, akun nonaktif, persetujuan lewat HTTP), `Api/AuthApiTest` dan `Api/DashboardNotificationApiTest` (login, 2FA sekali pakai/kedaluwarsa/terkunci, token, ganti password, dashboard, notifikasi milik sendiri). Hasil: 72 tes lolos (279 pengecekan) setelah dua perbaikan (V2b). Temuan nyata di kode: token penuh (kemampuan `*`) lolos `tokenCan('two-factor')` sehingga bisa memanggil `/auth/two-factor` dan `/resend`; diperbaiki di `AuthController` dengan `isTwoFactorToken()` (hanya token berkemampuan `two-factor` tanpa `*`). Tujuh kegagalan lain adalah kesalahan tes (kode transaksi uji melebihi 20 karakter).
- V3 audit keamanan (Diuji pemilik, lolos 94 tes): `app/Http/Middleware/SecurityHeaders.php` terdaftar global di `bootstrap/app.php` (X-Content-Type-Options, X-Frame-Options SAMEORIGIN, Referrer-Policy, Permissions-Policy, HSTS hanya lewat HTTPS; CSP sengaja belum dipasang karena Alpine dan skrip inline). Tes: `Security/RouteProtectionTest` (semua route non-publik wajib login; semua route web wajib `can:` kecuali 14 nama login-saja; API wajib `auth:sanctum` dan `api.access`; endpoint sensitif ber-throttle; tidak ada GET pengubah data kecuali `notifications.open`; semua pengubah data berlindung CSRF/token), `Security/SecurityHeadersTest`, `Security/ArchiveUploadSecurityTest` (HTML/PHP/SVG/EXE menyamar ditolak berdasarkan ISI file, >10 MB ditolak, nama simpan UUID, dokumen terbatas hanya pengunggah dan pengelola, header unduhan aman). `scripts/production-check.php` (hanya membaca; tidak mencetak rahasia; opsi `--env=`) dan `docs/SECURITY_AUDIT.md`.
- V4 performa dasar (dijalankan pemilik, dilaporkan "semuanya oke"; tabel laporan tidak dikirim ke asisten sehingga angka tidak dicatat): `phpunit.performance.xml` dan `tests/Performance/LargeDataPerformanceTest.php` (dijalankan terpisah dengan `vendor\bin\phpunit -c phpunit.performance.xml`, bukan bagian `php artisan test`); mengisi database tes dengan 5.000 nasabah, 60.000 baris saldo, 6.000 transaksi kas, 60.000 log audit, 20.000 notifikasi, 3.000 penerimaan; memeriksa jumlah query halaman utama (kecil vs besar, deteksi N+1), waktu halaman < 3 detik, penulisan buku besar < 0,5 detik, dan EXPLAIN enam query inti; laporan ke `storage\app\performance-report.md`; `docs/PERFORMANCE.md`. Catatan: `v4.zip` yang pertama terkirim berisi berkas sisa percobaan lama; yang benar `v4b.zip`.
- V5 UAT dan penutupan (Diuji pemilik: bagian A sampai J SEMUA lolos tanpa butir gagal, 28 November 2026): `docs/UAT_SKENARIO.md` (skenario per role dengan kriteria lulus), `docs/KESIAPAN_PRODUKSI.md` (daftar kesiapan produksi), `docs/LAPORAN_VALIDASI_FASE11.md`, `scripts/uat-users-create.php` dan `scripts/uat-users-deactivate.php` (akun `uat_<role>`, kata sandi uji `Uji-Coba-2026!`, dijalankan lewat `php artisan tinker`; dinonaktifkan, tidak dihapus, setelah UAT), `scripts/cleanup-leftovers.ps1` (bawaan hanya daftar; `-Apply` MEMINDAHKAN zip kerja dan `seed-test-notifications.php` ke folder sementara, tidak menyentuh berkas yang dilacak Git).
- Hasil `scripts/production-check.php` di komputer pemilik (mode pengembangan, wajar): GAGAL pada APP_ENV, APP_DEBUG=true, APP_URL bukan https, SESSION_SECURE_COOKIE, MAIL_MAILER=log, DB_USERNAME=root, DB_PASSWORD kosong, usesCleartextTraffic=true, APK rilis masih kunci debug. Semuanya masuk checklist produksi di `docs/KESIAPAN_PRODUKSI.md`.
- Dependency/konfigurasi: tidak ada paket baru. Perubahan konfigurasi: `phpunit.xml`, `phpunit.performance.xml`, `bootstrap/app.php` (SecurityHeaders).
- Error dan solusi: variabel `$login` menimpa parameter (api-smoke, sebelumnya); kode transaksi uji terlalu panjang (V2b); token penuh lolos pemeriksaan 2FA (V2b); kata "buka" pada `notifications.open` terdeteksi sebagai pengubah data padahal artinya membuka (V3b, dikecualikan dengan alasan); `.gitignore` perlindungan `storage/backups` dan `mobile/build` ada di berkas bersarang, pemeriksa dibaca ulang (V3b).
- Tes dan bukti: `php artisan test` 94 tes lolos (360 pengecekan). Belum tercakup: maggot, lele, inventaris, payout/penarikan, ekspor laporan, dua permintaan serentak pada saldo yang sama, uji penetrasi pihak ketiga, akun login nasabah (belum ada). Flutter: 24 tes (dari Fase 10).
- Git: branch `master`, commit terakhir `dc689c4`; seluruh pekerjaan Fase 1 sampai 12 belum di-commit. Sebelum commit: jalankan `scripts/cleanup-leftovers.ps1` (daftar dulu, lalu `-Apply` bila setuju), pastikan `mobile/build/`, `storage/backups/`, `.env` tidak ikut, nonaktifkan akun `uat_*`, tanyakan backup database terbaru, tampilkan ringkasan perubahan, dan minta persetujuan eksplisit pemilik.
- Risiko/TBD: SMTP sungguhan dan HTTPS produksi belum ada (2FA tidak bisa dipakai di produksi tanpa email); kunci rilis Android belum dibuat; CSP ditunda; konkurensi dua proses belum diuji; ambang nominal approval, tarif, dan rasio konversi tetap TBD pemilik; kata sandi uji UAT ada di skrip (khusus pengembangan).

Selesai Fase 11: V1 sampai V6 dan UAT A sampai J. Akun `uat_*` sudah dinonaktifkan, berkas sisa dipindah ke folder sementara, backup database dibuat (`storage\backups\20261128-152931`). Next step lengkap ada di 17.20.

Instruksi sesi berikutnya: sama dengan 17.15 sampai 17.18 (satu langkah utama per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, terminal pemilik cmd sehingga PowerShell dibungkus `powershell -NoProfile -Command`, ekstrak zip dengan `Expand-Archive`, jangan commit tanpa persetujuan, jangan `migrate:fresh` pada database aplikasi, baca file sebelum menimpa). Tes otomatis hanya boleh berjalan di `karaksa_waste_test`. Jangan membangun ulang Fase 1 sampai 11.

## 17.20 Checkpoint — 28 sampai 29 November 2026 (Sesi 6, Fase 11 penutup dan Fase 12 UI/UX web)

Checkpoint ini MENGGANTIKAN "Next step spesifik" pada 17.19. Isi 17.7 sampai 17.19 tetap berlaku sebagai riwayat.

- Fase 11 selesai. UAT (`docs/UAT_SKENARIO.md`) bagian A sampai J dilaporkan pemilik lolos semua. Akun `uat_*` dinonaktifkan; `scripts/cleanup-leftovers.ps1 -Apply` sudah dijalankan (8 berkas dipindah ke folder sementara); backup database dibuat dengan `scripts\backup.ps1` (database.sql 0,3 MB, 102 tabel, env.backup; folder arsip belum ada sehingga dilewati).
- V6 tes render halaman dan penjaga Blade (Diuji pemilik, lolos): `tests/Unit/BladeSafetyTest.php` (tanpa database; melarang `@php(...)` satu baris mendahului blok `@php ... @endphp` dalam berkas yang sama karena Blade memasangkan keduanya dan menelan `@if`/`@endif` di antaranya; memeriksa keseimbangan direktif; `@hasSection` dan `@sectionMissing` dihitung pembuka `if`), `tests/Feature/Views/BladeCompileTest.php` (mengompilasi semua tampilan dan memeriksa sintaks PHP), `tests/Feature/Views/PageRenderTest.php` (dashboard 10 role HTTP 200 dan memuat layout baru; semua halaman GET tanpa parameter tidak 5xx untuk super_admin, admin_operasional, bendahara, petugas_bank_sampah; halaman login, lupa password, 404). Berkas unduhan dan halaman berparameter tidak dibuka. Temuan nyata: `tickets/show.blade.php` memakai pola `@php(...)` sebelum blok `@php`; diubah ke bentuk blok. Hasil: `php artisan test` 116 tes lolos (411 pengecekan, 44,71 dtk).
- Fase 12 UI/UX web (Diuji pemilik, semua lolos). Pemilik memilih UI/UX sebelum commit, dengan fokus keempatnya: dashboard dan navigasi, form dan tabel, animasi dan umpan balik, tampilan HP dan PWA. Aturan lama "hanya kelas Tailwind yang sudah ada" TIDAK berlaku di Fase 12; setiap perubahan tampilan wajib diikuti `npm run build`. Setiap paket memiliki `scripts/add-lang-<paket>.php` untuk menambah teks ke `lang/id.json` dan `lang/en.json` (idempoten; bukan `merge-lang-f1.php`).
    - U1 fondasi: `resources/css/app.css` (gerak halus, bayangan, token `--kw-*`, `prefers-reduced-motion`), `resources/js/app.js` (store `toasts` + `window.kwToast`, bilah progres `#kw-progress`, kunci tombol saat POST agar tak klik ganda dengan reset 10 dtk, `data-no-loading`/`data-kw-keep`, pintasan `/` ke pencarian, pemulihan `pageshow`), `layouts/app.blade.php` (pesan sukses menjadi toast, tema tanpa kedip, theme-color #5f6b3a).
    - U2 navigasi dan dashboard: menu samping dibangun dari satu array `$navGroups` (Operasional, Keuangan dan aset, Layanan, Sistem; izin dan rute SAMA dengan sebelumnya, 20 butir), penanda aktif, kartu bawah; `dashboard.blade.php` baru (sapaan sesuai jam, hero, pekerjaan menunggu, kartu ringkasan bertahap, grafik batang beranimasi, lini masa aktivitas, keadaan kosong).
    - U3 autentikasi: `layouts/guest.blade.php` (dua sisi: sisi kiri tema bank sampah, kanan kartu isian; ganti bahasa dan tema sebelum masuk; jatuh kembali ke `public/css/karaksa.css` bila `public/build` belum ada) dan ulang `auth/login`, `auth/two-factor`, `auth/forgot-password`, `auth/reset-password`, `errors/layout` (403, 404, 419, 429, 500, 503). Nama isian, rute, dan aturan keamanan tidak berubah. Login: tombol tampil/sembunyi password dan peringatan Caps Lock.
    - U3b identitas: logo KARAKSA Kelompok 30 (dipotong bulat dari logo milik kelompok) di `public/images/logo-karaksa.png` dan `logo-karaksa-sm.png`, dipakai di menu samping, halaman masuk, ikon tab; kartu identitas "KKN UNTARA · Kelompok 30 · 2026, Universitas Tangerang Raya, Kadu Agung, Kec. Tigaraksa". TBD pemilik: logo bertulis "Ds. Kadu Agung" sedangkan teks aplikasi "Kelurahan Kadu Agung"; teks lama belum diseragamkan.
    - U4 form dan tabel: dialog konfirmasi bertema (`Alpine.store('confirm')`, `window.kwConfirm`) menggantikan `confirm()` bawaan pada form ber-`onsubmit="return confirm(...)"` (teks dibaca dengan menjalankan kode atribut; bila gagal, konfirmasi bawaan tetap), tombol berbahaya merah, Esc/klik latar = batal, jebakan Tab; gaya global isian, select, centang, file, tabel, keadaan kosong; penghitung karakter dan textarea tumbuh otomatis.
    - U5 layar sempit dan PWA: header tidak sesak (bantuan dan bahasa pindah ke menu profil di layar sempit), laci menu mengunci gulir dan bisa digeser untuk menutup, toast online/offline, gaya mode mandiri. Keputusan pemilik: TIDAK memakai bilah menu bawah (dihapus di U5d) dan TIDAK menampilkan tombol "Pasang aplikasi" di header (dihapus di U5e; pemasangan lewat ikon pasang bawaan browser).
    - U6 PWA: `public/manifest.webmanifest` (theme #5f6b3a, latar #f5f2e9), `public/offline.html` (bertema, terang/gelap, logo), `public/sw.js` (cache `kw-v2`, logo dan `/images/` ikut cache statis; halaman dan data tidak pernah disimpan).
- Error dan pelajaran Fase 12: (1) `ParseError` "expecting endif" di `layouts/app.blade.php` setelah U5: baris lama `@php(session(...))` dipasangkan Blade dengan `@endphp` blok baru di bawahnya sehingga menelan `@endif`; diperbaiki (u5b) dan dijaga oleh `BladeSafetyTest`. (2) Aturan CSS buatan sendiri yang tidak berlapis mengalahkan kelas Tailwind `lg:hidden` (bilah bawah tampil di desktop; kartu bawah menu samping); aturan eksplisit `@media (min-width: 1024px)` ditambahkan. Pelajaran: jangan menaruh `display` pada kelas buatan bila elemennya juga memakai utilitas Tailwind berlapis. (3) Hasil `php artisan view:clear` penting setelah mengganti layout. (4) Jangan menyimpan berkas `.blade.php` dengan Prettier (Format On Save di VS Code) karena merusak `@if` di dalam tag.
- Perubahan tes: 116 tes lolos (411 pengecekan). Belum tercakup: maggot, lele, inventaris, payout, ekspor (PDF/Excel), konkurensi dua proses, halaman berparameter dibuka sungguhan, aplikasi Flutter belum mengikuti tampilan baru.
- Git: branch `master`, commit terakhir `dc689c4`; seluruh pekerjaan Fase 1 sampai 12 belum di-commit. Pemeriksaan pra-commit sudah dilakukan: `.env`, `storage/backups/*`, dan `mobile/build` terabaikan (`git check-ignore`), dan `git add -n .` tidak memuat berkas terlarang. Keputusan pemilik: SATU commit besar.
- Risiko/TBD: SMTP sungguhan dan HTTPS produksi belum ada; kunci rilis Android belum dibuat dan `usesCleartextTraffic` aktif; CSP ditunda; kolom Keterangan riwayat saldo menampilkan kode `WDR-...` dua kali (kosmetik); istilah Desa atau Kelurahan; akun login nasabah belum ada.

Next step spesifik:

1. Pemilik memberi persetujuan eksplisit ("setuju commit"). Sebelum itu: jalankan `php artisan test` dan `npm run build` terakhir; cadangkan ulang database bila perlu; `git status --short` dan `git add -n .` untuk memastikan `.env`, `storage/backups/`, `mobile/build/` tidak ikut. Lalu satu commit besar dengan atribusi `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>` dan `Claude-Session: https://claude.ai/code/session_01Skvzj6wZmSSDdixY69Gvhu`; jangan `git push` tanpa diminta.
2. Perbaikan kecil: duplikasi kode WDR; keputusan Desa/Kelurahan; tes otomatis maggot, lele, inventaris, payout, ekspor.
3. Opsional sesuai kebutuhan KKN: buku panduan pengguna per role, data contoh untuk demo/presentasi, bahan laporan akhir, tampilan Flutter mengikuti tema baru.
4. Persiapan produksi mengikuti `docs/KESIAPAN_PRODUKSI.md` bila domain dan SMTP sudah dipilih. Fase 13 (website publik) setelah aplikasi stabil.

Instruksi sesi berikutnya: sama dengan 17.15 sampai 17.19 (satu langkah utama per balasan dengan `YANG HARUS KAMU LAKUKAN SEKARANG:`, terminal pemilik cmd sehingga PowerShell dibungkus `powershell -NoProfile -Command`, ekstrak zip dengan `Expand-Archive`, jangan commit tanpa persetujuan, jangan `migrate:fresh` pada database aplikasi, baca file sebelum menimpa), kecuali aturan Tailwind di atas. Tes otomatis hanya boleh berjalan di `karaksa_waste_test`. Jangan membangun ulang Fase 1 sampai 12.

**Akhir MASTER SPECIFICATION KARAKSA WASTE**  
 Dokumen ini harus diperbarui saat ada keputusan baru, perubahan scope, perubahan desain, atau checkpoint implementasi.
