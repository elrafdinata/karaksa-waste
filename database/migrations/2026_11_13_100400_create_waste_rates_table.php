<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Versi tarif per jenis sampah. Versi lama TIDAK ditimpa; tarif baru = baris baru
        // dengan tanggal berlaku baru. Tarif aktual masih TBD, jadi tidak ada data awal.
        Schema::create('waste_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('waste_category_id')->constrained('waste_categories')->restrictOnDelete();
            $table->decimal('rate', 15, 2);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            // draft | approved | retired
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['waste_category_id', 'effective_from']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_rates');
    }
};
