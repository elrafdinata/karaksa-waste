<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aset bertanda (satu baris = satu unit fisik). Tidak masuk buku stok; barang dipinjam tidak dianggap hilang.
        Schema::create('inventory_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_tag', 30)->unique();
            $table->foreignId('item_id')->constrained('inventory_items');
            // good | fair | damaged
            $table->string('condition', 20)->default('good');
            // available | loaned | repair | retired
            $table->string('status', 20)->default('available');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_assets');
    }
};
