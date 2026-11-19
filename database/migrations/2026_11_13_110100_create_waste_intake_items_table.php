<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_intake_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('waste_intake_id')->constrained('waste_intakes')->restrictOnDelete();
            $table->foreignId('waste_category_id')->constrained('waste_categories')->restrictOnDelete();
            $table->decimal('weight', 10, 3);
            $table->string('unit', 10)->default('kg');
            // Snapshot tarif saat intake dikonfirmasi; kosong bila tarif belum diatur (TBD).
            $table->foreignId('waste_rate_id')->nullable()->constrained('waste_rates')->restrictOnDelete();
            $table->decimal('rate_snapshot', 15, 2)->nullable();
            $table->decimal('calculated_value', 15, 2)->nullable();
            // bank_sampah | organik | residu | b3_khusus
            $table->string('destination_module', 30);
            // pending | routed | cancelled
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('destination_module');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_intake_items');
    }
};
