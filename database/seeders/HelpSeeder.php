<?php

namespace Database\Seeders;

use App\Modules\Help\Models\HelpArticle;
use App\Modules\Help\Models\HelpArticleStep;
use App\Modules\Help\Models\HelpCategory;
use Illuminate\Database\Seeder;

/** Isi awal Pusat Bantuan. Aman dijalankan ulang: tidak menimpa artikel yang sudah ada atau sudah diubah admin. */
class HelpSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'MLI' => ['Memulai', 1],
            'ARS' => ['Arsip dan dokumen', 2],
            'PNG' => ['Pengaduan', 3],
            'UMM' => ['Umum', 9],
        ];

        $cat = [];
        foreach ($categories as $code => [$name, $order]) {
            $cat[$code] = HelpCategory::firstOrCreate(['code' => $code], ['name' => $name, 'sort_order' => $order, 'is_active' => true]);
        }

        // Tur pengenalan pertama kali.
        if (! HelpArticle::where('tour_key', HelpArticle::TOUR)->exists()) {
            $tour = HelpArticle::create([
                'category_id' => $cat['MLI']->id, 'type' => 'tutorial', 'title' => 'Mengenal KARAKSA WASTE',
                'summary' => 'Tur singkat untuk pengguna baru: menu, arsip, log harian, pengaduan, dan bantuan.',
                'body' => 'Ikuti langkah-langkah berikut untuk mengenal tampilan dan menu utama. Menu yang terlihat bergantung pada peran dan izin akunmu.',
                'audience' => 'all', 'tour_key' => HelpArticle::TOUR, 'status' => HelpArticle::PUBLISHED, 'sort_order' => 0,
            ]);

            $this->steps($tour, [
                ['Menu samping', 'Semua modul ada di menu samping. Bila ada menu yang tidak terlihat, berarti akunmu tidak memiliki izin untuk modul itu. Hubungi Admin Operasional bila kamu merasa membutuhkannya.'],
                ['Pengumuman', 'Buka menu Pengumuman untuk membaca informasi terbaru dari pengelola. Pengumuman yang belum kamu baca diberi tanda Baru.'],
                ['Log Harian', 'Petugas mencatat kegiatan harian di menu Log Harian, lengkap dengan foto atau dokumen. Catatan sendiri masih bisa dikoreksi selama 24 jam.'],
                ['Arsip Digital', 'Dokumen resmi disimpan di Arsip Digital dengan riwayat versi. Setiap file maksimal 10 MB dan hanya bisa diunduh oleh yang berhak.'],
                ['Pengaduan', 'Keluhan atau pertanyaan nasabah dicatat sebagai tiket di menu Pengaduan, lalu diproses sampai selesai atau ditolak dengan alasan.'],
                ['Pusat Bantuan', 'Bila bingung, buka Pusat Bantuan. Kamu bisa mencari panduan dan membuka kembali tur ini kapan saja.'],
            ]);
        }

        $this->article($cat['ARS'], 'guide', 'Cara mengunggah dokumen ke Arsip Digital', 'Langkah singkat mengunggah dokumen beserta aturan file.', null, [
            ['Buka Arsip Digital', 'Pilih menu Arsip Digital, lalu tab Unggah dokumen. Tab ini hanya ada bila akunmu berhak mengunggah.'],
            ['Isi data dokumen', 'Isi judul, kategori, tanggal dokumen, dan keterangan. Pilih siapa yang boleh membuka: semua staf yang berhak, atau terbatas.'],
            ['Pilih file dan simpan', 'Pilih file PDF, Word, Excel, CSV, atau gambar (JPG, PNG, WEBP) maksimal 10 MB, lalu simpan. File yang persis sama dengan yang sudah ada akan ditolak.'],
            ['Perbarui dengan versi baru', 'Untuk mengganti isi dokumen, buka dokumennya lalu unggah versi baru beserta catatan perubahan. Versi lama tetap tersimpan.'],
        ]);

        $this->article($cat['PNG'], 'guide', 'Cara mencatat pengaduan nasabah', 'Mencatat tiket atas nama nasabah dan memprosesnya.', null, [
            ['Buat tiket baru', 'Buka menu Pengaduan, pilih Tiket baru. Isi kode nasabah (misalnya NSB-2026-0001) atau nama pelapor bila bukan nasabah.'],
            ['Isi kategori dan uraian', 'Pilih kategori dan modul terkait, tulis perihal dan uraian, dan lampirkan bukti bila ada.'],
            ['Proses tiket', 'Ambil tiket sebagai PIC, ubah status menjadi Diproses, balas, lalu tutup dengan hasil penyelesaian. Tiket yang ditolak wajib disertai alasan.'],
        ]);

        $this->article($cat['UMM'], 'faq', 'Mengapa menu tertentu tidak muncul di akun saya?', 'Menu mengikuti peran dan izin akun.',
            'Setiap akun memiliki peran dengan izin tertentu. Menu yang tidak muncul berarti izin untuk modul itu belum diberikan. Hubungi Admin Operasional bila kamu membutuhkan akses tambahan.', []);

        $this->article($cat['ARS'], 'faq', 'Apa batas ukuran dan jenis file yang bisa diunggah?', 'Maksimal 10 MB per file.',
            'Setiap file maksimal 10 MB. Jenis yang diterima: PDF, Word (DOC, DOCX), Excel (XLS, XLSX), CSV, dan gambar (JPG, PNG, WEBP). File yang persis sama dengan yang sudah ada di arsip akan ditolak.', []);
    }

    /** @param list<array{0: string, 1: string}> $steps */
    private function article(HelpCategory $category, string $type, string $title, string $summary, ?string $body, array $steps): void
    {
        if (HelpArticle::where('category_id', $category->id)->where('title', $title)->exists()) {
            return;
        }

        $article = HelpArticle::create([
            'category_id' => $category->id, 'type' => $type, 'title' => $title, 'summary' => $summary, 'body' => $body,
            'audience' => 'all', 'status' => HelpArticle::PUBLISHED, 'sort_order' => 0,
        ]);

        $this->steps($article, $steps);
    }

    /** @param list<array{0: string, 1: string}> $steps */
    private function steps(HelpArticle $article, array $steps): void
    {
        foreach ($steps as $i => [$title, $body]) {
            HelpArticleStep::create(['article_id' => $article->id, 'position' => $i + 1, 'title' => $title, 'body' => $body]);
        }
    }
}
