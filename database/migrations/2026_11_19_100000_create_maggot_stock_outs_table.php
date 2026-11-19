<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengeluaran stok maggot di luar penebusan dan penjualan: pemakaian pakan lele dan susut/rusak/kedaluwarsa.
        // Mengurangi stok batch lewat buku pergerakan stok.
        Schema::create('maggot_stock_outs', function (Blueprint $table) {
            $table->id();
            $table->string('out_code', 20)->unique();
            // feed_usage | loss | damaged | expired
            $table->string('kind', 20);
            $table->foreignId('batch_id')->constrained('maggot_batches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('maggot_products')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->date('occurred_on');
            // Tujuan pakan (teks bebas, mis. nama kolam) sampai modul Lele tersedia di Fase 5.
            $table->string('destination', 150)->nullable();
            $table->text('reason')->nullable();
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reverse_reason')->nullable();
            $table->timestamps();

            $table->index('kind');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maggot_stock_outs');
    }
};
