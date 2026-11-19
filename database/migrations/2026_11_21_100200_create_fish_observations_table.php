<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Observasi pertumbuhan/populasi. Bila estimasi berbeda dari populasi tercatat, selisihnya
        // dicatat sebagai penyesuaian beralasan di buku populasi (bukan menimpa angka).
        Schema::create('fish_observations', function (Blueprint $table) {
            $table->id();
            $table->string('observation_code', 20)->unique();
            $table->foreignId('pond_id')->constrained('fish_ponds')->restrictOnDelete();
            $table->date('observed_on');
            $table->unsignedInteger('population_before');
            $table->unsignedInteger('estimated_population');
            $table->decimal('avg_weight_g', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['pond_id', 'observed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fish_observations');
    }
};
