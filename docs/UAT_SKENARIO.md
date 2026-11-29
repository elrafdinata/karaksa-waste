# UAT KARAKSA WASTE — skenario uji penerimaan

UAT = uji oleh pemakai sungguhan: apakah alur kerja sehari-hari benar dan masuk akal.
Lakukan di komputer pengembangan dengan **data contoh** (jangan data nasabah asli).

## Persiapan (sekali)
1. Buat akun uji: `php artisan tinker scripts/uat-users-create.php`. Kata sandi semua akun: `Uji-Coba-2026!`
   Akun: `uat_admin_operasional`, `uat_petugas_pemilahan`, `uat_petugas_bank_sampah`, `uat_operator_maggot`,
   `uat_operator_lele`, `uat_petugas_residu`, `uat_bendahara`, `uat_bendahara_2`, `uat_petugas_kemitraan`.
2. Kode 2FA (Super Admin, Admin Operasional, Bendahara) ada di bagian paling bawah `storage\logs\laravel.log`.
3. Jalankan server: `php artisan serve`. Pakai jendela browser terpisah (atau mode incognito) untuk tiap akun.
4. Cadangkan database dulu: `powershell -NoProfile -ExecutionPolicy Bypass -File scripts\backup.ps1`.
5. Selesai UAT: `php artisan tinker scripts/uat-users-deactivate.php`.

Isi kolom **Hasil**: L = lolos, G = gagal (tulis apa yang terjadi), T = tidak bisa diuji.
Untuk setiap G, catat: halaman, langkah, pesan yang tampil.

## A. Menyiapkan data dasar (Super Admin)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| A1 | Masuk sebagai Super Admin, isi kode 2FA | Masuk ke dashboard | |
| A2 | Tarif Sampah: buat tarif untuk 2 kategori sampah | Tarif berstatus draf/menunggu persetujuan | |
| A3 | Masuk sebagai `uat_admin_operasional` (2FA), setujui tarif tadi | Tarif aktif. Pembuat tarif tidak bisa menyetujui tarifnya sendiri | |
| A4 | Maggot > Aturan: buat dan setujui aturan konversi organik→kredit maggot (orang berbeda) | Aturan aktif | |
| A5 | Nasabah: tambah 2 nasabah contoh | Kode nasabah otomatis, status aktif | |

## B. Petugas Pemilahan (`uat_petugas_pemilahan`)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| B1 | Menu hanya menampilkan modul yang boleh (tidak ada Keuangan, Pengguna) | Menu sesuai role | |
| B2 | Pemilahan > Buat: catat penerimaan dari nasabah (sampah bernilai + organik + residu) | Tersimpan sebagai draf | |
| B3 | Konfirmasi penerimaan | Status terkonfirmasi; tiap jenis diarahkan otomatis ke Bank Sampah / Organik / Residu tanpa input ulang | |
| B4 | Batalkan satu penerimaan draf dengan alasan | Status batal, alasan tercatat | |
| B5 | Coba buka alamat `/keuangan` langsung di browser | Ditolak (403) | |

## C. Petugas Bank Sampah (`uat_petugas_bank_sampah`)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| C1 | Bank Sampah > Setoran: verifikasi setoran dari B3 | Saldo Rp nasabah bertambah sesuai tarif aktif | |
| C2 | Lihat Saldo > nasabah > riwayat | Ada baris kredit dengan saldo sesudahnya | |
| C3 | Ajukan penarikan Rp4.000 | Ditolak (minimum Rp5.000) | |
| C4 | Ajukan penarikan melebihi saldo | Ditolak | |
| C5 | Ajukan penarikan Rp5.000 | Status menunggu; saldo BELUM berkurang | |
| C6 | Klik tombol ajukan dua kali cepat | Hanya satu permintaan terbentuk | |
| C7 | Setujui lalu tandai dibayar (orang yang berwenang, bukan pengaju) | Saldo berkurang tepat setelah dibayar | |
| C8 | Reversal sebuah setoran dengan alasan | Saldo kembali; riwayat lama tetap ada, tercatat sebagai entri pembalik | |

## D. Operator Maggot (`uat_operator_maggot`)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| D1 | Maggot > Intake: konfirmasi intake organik dari B3 | Kredit maggot nasabah bertambah sesuai aturan konversi | |
| D2 | Buat batch, catat panen | Stok batch bertambah (kg) | |
| D3 | Penebusan nasabah 40 gram | Ditolak (minimum 50 gram) | |
| D4 | Penebusan 100 gram | Kredit dan stok fisik berkurang bersamaan | |
| D5 | Penebusan melebihi kredit atau stok | Ditolak, tidak ada yang berubah | |
| D6 | Pemakaian maggot sebagai pakan lele | Stok maggot berkurang, tercatat ke kolam | |
| D7 | Penjualan maggot | Stok berkurang; ada tombol "Catat ke kas" (belum otomatis masuk kas) | |

## E. Operator Lele (`uat_operator_lele`)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| E1 | Tambah kolam, tebar benih | Populasi tercatat | |
| E2 | Catat kematian lebih banyak dari populasi | Ditolak (populasi tidak boleh minus) | |
| E3 | Catat observasi, panen, lalu penjualan | Populasi dan hasil panen konsisten | |
| E4 | Reversal sebuah panen dengan alasan | Populasi kembali; riwayat tetap | |

## F. Petugas Residu (`uat_petugas_residu`)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| F1 | Konfirmasi catatan residu dari B3 | Residu tercatat | |
| F2 | Catat pembuangan/pengolahan | Sisa residu berkurang; tidak ada pilihan pembakaran bahan berbahaya | |

## G. Bendahara (`uat_bendahara` dan `uat_bendahara_2`, keduanya 2FA)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| G1 | Keuangan: ajukan kas masuk Rp500.000 sebagai `uat_bendahara` | Status menunggu; saldo kas belum berubah | |
| G2 | Coba setujui sendiri | Ditolak ("pembuat tidak boleh menyetujui") | |
| G3 | Masuk sebagai `uat_bendahara_2`, setujui | Saldo kas bertambah Rp500.000 | |
| G4 | Ajukan kas keluar melebihi saldo lalu setujui | Gagal disetujui; saldo kas tidak minus | |
| G5 | Reversal transaksi kas dengan alasan | Saldo kembali; riwayat tetap | |
| G6 | Dari penjualan maggot/lele atau payout: klik "Catat ke kas" | Transaksi kas terbentuk menunggu persetujuan, tidak dobel bila diklik ulang | |
| G7 | Tutup periode bulan ini, lalu ajukan transaksi bertanggal bulan itu | Ditolak karena periode tutup | |
| G8 | Rekonsiliasi: bandingkan saldo buku dengan saldo hitung | Selisih tampil dan bisa dicatat | |
| G9 | Laporan keuangan: unduh PDF dan Excel | Berkas terunduh, angka cocok dengan layar | |

## H. Petugas Kemitraan (`uat_petugas_kemitraan`)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| H1 | Tambah mitra dan perjanjian | Tersimpan | |
| H2 | Catat dana bantuan terikat, lalu coba dipakai di luar peruntukan | Ditolak kecuali perjanjian mengizinkan dan disetujui | |
| H3 | Bantuan barang | Masuk inventaris setelah diterima, BUKAN pendapatan kas | |

## I. Admin Operasional (`uat_admin_operasional`)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| I1 | Pengguna: buat akun baru | Wajib ganti password saat masuk pertama | |
| I2 | Nonaktifkan akun itu | Tidak bisa masuk lagi | |
| I3 | Inventaris: pengadaan → penerimaan barang → stok bertambah | Stok sesuai jumlah diterima | |
| I4 | Hitung stok (stock count) dengan selisih | Selisih dicatat sebagai penyesuaian beralasan | |
| I5 | Pengaduan: buat, tangani, selesaikan; Log Harian; Pengumuman | Status dan notifikasi berjalan | |
| I6 | Arsip: unggah PDF; unggah file .exe atau >10 MB | PDF masuk; yang lain ditolak | |
| I7 | Cari kata kunci di kotak pencarian atas | Hasil hanya dari modul yang boleh dilihat | |

## J. Lintas role (siapa saja)
| # | Langkah | Yang seharusnya terjadi | Hasil |
|---|---|---|---|
| J1 | Dashboard tiap role | Angka dan tugas sesuai role | |
| J2 | Lonceng notifikasi: baca, tandai semua dibaca | Angka belum dibaca berkurang | |
| J3 | Ganti bahasa ID↔EN dan tema terang↔gelap | Tampilan berubah, tersimpan | |
| J4 | Diam 15 menit (role 2FA) atau 30 menit lainnya | Sesi berakhir, diminta masuk lagi | |
| J5 | Salah password 5 kali | Dibatasi sementara | |
| J6 | Buka di layar HP (lebar sempit) | Menu menjadi laci, tabel menjadi kartu | |
| J7 | Tombol "Pasang aplikasi" (PWA) | Terpasang; saat offline tampil halaman offline | |
| J8 | Log Audit (Super Admin) | Semua aksi di atas tercatat dengan pelaku dan alasan | |

## Kriteria lulus
- Semua butir **C3–C8, D3–D5, E2, G2–G7, H2–H3** (aturan uang, stok, dan persetujuan) harus L.
- Butir lain boleh ada G kecil (tampilan/kata) asal tidak menyentuh saldo, stok, izin, atau data pribadi.
- Setiap G dilaporkan; yang menyentuh saldo/stok/izin diperbaiki sebelum dipakai nyata.
