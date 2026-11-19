<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembuangan/penyerahan residu ke tujuan atau penyedia layanan. Dikoreksi lewat reversal.
        Schema::create('residual_disposals', function (Blueprint $table) {
            $table->id();
            $table->string('disposal_code', 20)->unique();
            $table->foreignId('record_id')->constrained('residual_records')->restrictOnDelete();
            $table->date('disposal_date');
            $table->string('destination', 150);
            $table->decimal('quantity', 10, 3);
            // Referensi dokumen (mis. nomor berita acara) sampai penyimpanan file tersedia (TBD).
            $table->string('document_reference', 150)->nullable();
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reverse_reason')->nullable();
            $table->timestamps();

            $table->index('record_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('residual_disposals');
    }
};
