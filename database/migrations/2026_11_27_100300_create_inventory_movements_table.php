<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buku pergerakan stok: hanya-tambah. Koreksi lewat baris reversal, tidak pernah mengubah atau menghapus baris.
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movement_code', 30)->unique();
            $table->foreignId('item_id')->constrained('inventory_items');
            // in | out | transfer | damaged | lost | adjust_in | adjust_out | reversal
            $table->string('movement_type', 20);
            $table->decimal('quantity', 14, 3);
            $table->foreignId('source_location_id')->nullable()->constrained('stock_locations');
            $table->foreignId('destination_location_id')->nullable()->constrained('stock_locations');
            $table->decimal('source_after', 14, 3)->nullable();
            $table->decimal('destination_after', 14, 3)->nullable();
            $table->text('reason')->nullable();
            // Tautan ke dokumen sumber (pengadaan, opname, dukungan mitra) pada paket berikutnya.
            $table->string('reference_type', 40)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            // Satu pergerakan hanya dapat di-reversal satu kali.
            $table->foreignId('reversal_of')->nullable()->unique()->constrained('inventory_movements');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['item_id', 'id']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
