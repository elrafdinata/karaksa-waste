# Uji performa dasar (Fase 11, V4)

Menjalankan (hanya menyentuh database tes `karaksa_waste_test`, datanya dibatalkan di akhir):

    vendor\bin\phpunit -c phpunit.performance.xml

Laporan tertulis ke layar dan ke `storage\app\performance-report.md`.

Yang diperiksa:
1. Jumlah query tiap halaman utama pada data kecil dibanding data besar (naik berarti N+1).
2. Waktu halaman < 3 detik dan penulisan buku besar < 0,5 detik di atas data besar.
3. Query inti memakai indeks (EXPLAIN).

Data besar buatan: 5.000 nasabah, 60.000 baris saldo, 6.000 transaksi kas, 60.000 log audit,
20.000 notifikasi, 3.000 penerimaan. Itu jauh di atas kebutuhan satu kelurahan.
Waktu di laptop pengembangan; server produksi akan berbeda, jadi angka dipakai sebagai pembanding.
