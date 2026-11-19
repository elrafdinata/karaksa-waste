<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buku pergerakan stok fisik maggot. Hanya ditambah, tidak diubah/dihapus.
        // Stok per (batch, produk) = balance_after pada pergerakan terakhir pasangan itu.
        Schema::create('maggot_batch_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('maggot_batches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('maggot_products')->restrictOnDelete();
            // harvest | redemption | feed_usage | sale | loss | reversal | adjustment
            $table->string('movement_type', 20);
            // in | out
            $table->string('direction', 5);
            $table->decimal('quantity', 12, 3);
            $table->decimal('balance_after', 12, 3);
            $table->string('unit', 10)->default('kg');
            // Asal/tujuan bebas (mis. kolam lele, pembeli) sampai modul terkait tersedia.
            $table->string('counterparty', 150)->nullable();
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['batch_id', 'product_id', 'id'], 'maggot_movements_stock_lookup');
            $table->unique(['reference_type', 'reference_id', 'movement_type'], 'maggot_movements_reference_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maggot_batch_movements');
    }
};
