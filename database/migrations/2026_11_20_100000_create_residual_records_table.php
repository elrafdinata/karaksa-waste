<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan residu: satu item intake bertujuan residu = satu catatan. Tanpa saldo/kredit nasabah.
        // Stok residu = accepted_weight dikurangi pembuangan berstatus recorded.
        Schema::create('residual_records', function (Blueprint $table) {
            $table->id();
            $table->string('record_code', 20)->unique();
            $table->foreignId('waste_intake_item_id')->unique()->constrained('waste_intake_items')->restrictOnDelete();
            $table->foreignId('waste_category_id')->constrained('waste_categories')->restrictOnDelete();
            // Berat saat ditimbang di intake.
            $table->decimal('weight', 10, 3);
            $table->decimal('accepted_weight', 10, 3)->nullable();
            $table->timestamp('received_at');
            // Tindakan penanganan (teks bebas, harus sesuai ketentuan lingkungan dan keselamatan).
            $table->string('handling_method', 200)->nullable();
            $table->foreignId('location_id')->nullable()->constrained('stock_locations')->restrictOnDelete();
            // Bukti berupa referensi teks sampai penyimpanan file tersedia (TBD).
            $table->text('evidence_note')->nullable();
            // pending | stored | cancelled
            $table->string('status', 20)->default('pending');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('residual_records');
    }
};
