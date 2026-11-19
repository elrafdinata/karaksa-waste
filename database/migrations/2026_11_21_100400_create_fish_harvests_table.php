<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Panen lele: jumlah ekor mengurangi populasi kolam; berat (kg) menjadi stok hasil panen untuk dijual.
        Schema::create('fish_harvests', function (Blueprint $table) {
            $table->id();
            $table->string('harvest_code', 20)->unique();
            $table->foreignId('pond_id')->constrained('fish_ponds')->restrictOnDelete();
            $table->date('harvested_on');
            $table->unsignedInteger('harvest_count');
            $table->decimal('weight_kg', 12, 3);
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
        Schema::dropIfExists('fish_harvests');
    }
};
