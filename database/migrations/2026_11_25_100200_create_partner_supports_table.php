<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dukungan yang diterima dari mitra. Uang masuk buku kas lewat "Catat ke kas" (modul Keuangan);
        // barang berstatus menunggu inventaris (modul Inventaris belum ada) dan bukan pendapatan kas;
        // jasa hanya mencatat nilai estimasi. Dukungan tidak dihapus; koreksi lewat pembatalan beralasan.
        Schema::create('partner_supports', function (Blueprint $table) {
            $table->id();
            $table->string('support_code', 20)->unique();
            $table->foreignId('partnership_id')->constrained('partnerships')->restrictOnDelete();
            // money | goods | service
            $table->string('kind', 10);
            $table->string('module', 30);
            $table->string('description', 255);
            $table->decimal('quantity', 12, 3)->nullable();
            $table->string('unit', 20)->nullable();
            // Uang: nominal. Barang/jasa: nilai estimasi (boleh kosong).
            $table->decimal('amount', 15, 2)->nullable();
            $table->date('received_on');
            $table->text('purpose')->nullable();
            $table->string('item_condition', 100)->nullable();
            // Referensi bukti (nomor surat/berita acara). Unggah berkas menunggu penyimpanan file.
            $table->string('evidence_note', 255)->nullable();
            // recorded | cancelled
            $table->string('status', 20)->default('recorded');
            $table->text('cancel_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->unsignedBigInteger('cash_transaction_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_supports');
    }
};
