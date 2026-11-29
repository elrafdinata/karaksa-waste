<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penerimaan barang dukungan mitra ke stok (tombol eksplisit). Bukan kas dan bukan pendapatan.
        // Satu dukungan boleh diterima bertahap; jumlah aktif tidak melebihi jumlah dukungan.
        Schema::create('partner_goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_code', 30)->unique();
            $table->foreignId('support_id')->constrained('partner_supports');
            $table->foreignId('item_id')->constrained('inventory_items');
            $table->foreignId('location_id')->constrained('stock_locations');
            $table->decimal('quantity', 14, 3);
            $table->date('received_on');
            // Hasil pemeriksaan kondisi saat diterima.
            $table->string('condition_note', 255)->nullable();
            $table->text('notes')->nullable();
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->text('reverse_reason')->nullable();
            $table->foreignId('movement_id')->nullable()->constrained('inventory_movements');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['support_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_goods_receipts');
    }
};
