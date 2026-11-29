<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stok opname: hasil hitung fisik TIDAK langsung mengubah stok. Stok baru berubah saat disetujui orang lain.
        Schema::create('inventory_counts', function (Blueprint $table) {
            $table->id();
            $table->string('count_code', 30)->unique();
            $table->foreignId('location_id')->constrained('stock_locations');
            // pending | approved | rejected | cancelled
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('inventory_count_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('count_id')->constrained('inventory_counts');
            $table->foreignId('item_id')->constrained('inventory_items');
            // Stok menurut sistem saat dihitung (potret), hasil hitung fisik, dan selisih (hitung - sistem).
            $table->decimal('system_qty', 14, 3);
            $table->decimal('counted_qty', 14, 3);
            $table->decimal('difference', 14, 3);
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['count_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_count_lines');
        Schema::dropIfExists('inventory_counts');
    }
};
