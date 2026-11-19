<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dibuat otomatis dari item intake berklasifikasi B3/khusus.
        // Kolom bukti (foto/dokumen) ditambah di Fase 8 saat tabel dokumen ada.
        Schema::create('special_waste_records', function (Blueprint $table) {
            $table->id();
            $table->string('record_code', 20)->unique();
            $table->foreignId('waste_intake_item_id')->unique()->constrained('waste_intake_items')->restrictOnDelete();
            $table->foreignId('waste_category_id')->constrained('waste_categories')->restrictOnDelete();
            $table->decimal('weight', 10, 3);
            $table->string('unit', 10)->default('kg');
            $table->string('source_name', 150)->nullable();
            $table->string('handling_destination', 150)->nullable();
            // recorded | handed_over
            $table->string('status', 20)->default('recorded');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_waste_records');
    }
};
