<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aturan konversi organik -> kredit maggot. Berversi dan bertanggal efektif (seperti tarif).
        // Satuan: kredit (= gram maggot setara) per kg bahan organik. Nilainya TIDAK di-seed (TBD, Spesifikasi 16.2).
        Schema::create('maggot_conversion_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('waste_category_id')->constrained('waste_categories')->restrictOnDelete();
            $table->decimal('credit_per_unit', 12, 3);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            // draft | approved | retired
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['waste_category_id', 'status', 'effective_from'], 'maggot_rules_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maggot_conversion_rules');
    }
};
