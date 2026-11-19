<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fish_ponds', function (Blueprint $table) {
            $table->id();
            $table->string('pond_code', 20)->unique();
            $table->string('name', 100);
            // Kapasitas maksimum (ekor); informasi saja, tidak diblokir (aturan kapasitas belum ditetapkan master).
            $table->unsignedInteger('capacity_count')->nullable();
            $table->foreignId('location_id')->nullable()->constrained('stock_locations')->restrictOnDelete();
            // active | inactive
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fish_ponds');
    }
};
