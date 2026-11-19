<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maggot_batches', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code', 20)->unique();
            $table->string('source', 150)->nullable();
            $table->date('started_at');
            $table->foreignId('location_id')->constrained('stock_locations')->restrictOnDelete();
            // active | closed (batch ditutup tidak menerima panen baru; stok tetap bisa dipakai)
            $table->string('current_status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('current_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maggot_batches');
    }
};
