# MASTER SPECIFICATION KARAKSA WASTE
**Dokumen Induk Kebutuhan, Desain Database, Arsitektur Sistem, dan Roadmap**  
Versi: 1.0 — Baseline per 12 November 2026  
Status: Spesifikasi awal lengkap; implementasi aplikasi belum dimulai  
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

**Akhir MASTER SPECIFICATION KARAKSA WASTE**  
Dokumen ini harus diperbarui saat ada keputusan baru, perubahan scope, perubahan desain, atau checkpoint implementasi.
