<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penebaran bibit. Menambah populasi kolam lewat fish_population_movements.
        Schema::create('fish_stockings', function (Blueprint $table) {
            $table->id();
            $table->string('stocking_code', 20)->unique();
            $table->foreignId('pond_id')->constrained('fish_ponds')->restrictOnDelete();
            $table->date('stocked_on');
            $table->string('seed_source', 150)->nullable();
            $table->unsignedInteger('initial_count');
            $table->decimal('avg_weight_g', 8, 2)->nullable();
            $table->boolean('is_estimate')->default(false);
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reverse_reason')->nullable();
            $table->timestamps();

            $table->index('pond_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fish_stockings');
    }
};
