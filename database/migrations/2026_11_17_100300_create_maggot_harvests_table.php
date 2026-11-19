<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maggot_harvests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('maggot_batches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('maggot_products')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->date('harvested_at');
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->text('reverse_reason')->nullable();
            $table->timestamps();

            $table->index('batch_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maggot_harvests');
    }
};
