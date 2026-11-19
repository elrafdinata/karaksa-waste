<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penjualan maggot: mengurangi stok batch. Harga dan total disimpan sebagai salinan.
        Schema::create('maggot_sales', function (Blueprint $table) {
            $table->id();
            $table->string('sale_code', 20)->unique();
            $table->string('buyer_name', 150);
            $table->foreignId('batch_id')->constrained('maggot_batches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('maggot_products')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->decimal('price_per_unit', 15, 2);
            $table->decimal('total_amount', 15, 2);
            $table->string('payment_reference', 100)->nullable();
            $table->date('sold_at');
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->text('reverse_reason')->nullable();
            // Diisi saat modul Keuangan (buku kas) tersedia; penjualan ini yang akan dihubungkan ke kas masuk.
            $table->unsignedBigInteger('cash_transaction_id')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maggot_sales');
    }
};
