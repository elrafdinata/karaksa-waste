<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penerimaan barang: baru di sini stok bertambah (lewat StockLedger, jenis Masuk, tertaut ke penerimaan).
        Schema::create('purchase_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_code', 30)->unique();
            $table->foreignId('purchase_id')->constrained('purchases');
            $table->foreignId('location_id')->constrained('stock_locations');
            $table->date('received_on');
            $table->text('notes')->nullable();
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->text('reverse_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('purchase_receipts');
            $table->foreignId('item_id')->constrained('inventory_items');
            $table->decimal('quantity_received', 14, 3);
            $table->foreignId('movement_id')->nullable()->constrained('inventory_movements');
            $table->timestamps();

            $table->unique(['receipt_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_receipt_items');
        Schema::dropIfExists('purchase_receipts');
    }
};
