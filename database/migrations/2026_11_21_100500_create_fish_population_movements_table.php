<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buku populasi lele per kolam. Hanya ditambah; populasi = balance_after pada entri terakhir.
        // is_estimate menandai entri yang jumlahnya berupa estimasi (Spesifikasi 4.5).
        Schema::create('fish_population_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pond_id')->constrained('fish_ponds')->restrictOnDelete();
            // stocking | mortality | harvest | adjustment | reversal
            $table->string('movement_type', 20);
            // in | out
            $table->string('direction', 5);
            $table->unsignedInteger('count');
            $table->unsignedInteger('balance_after');
            $table->boolean('is_estimate')->default(false);
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['pond_id', 'id']);
            $table->unique(['reference_type', 'reference_id', 'movement_type'], 'fish_population_reference_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fish_population_movements');
    }
};
