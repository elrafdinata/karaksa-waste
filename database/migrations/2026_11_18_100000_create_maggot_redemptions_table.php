<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penebusan maggot: mengurangi kredit maggot nasabah DAN stok batch dalam satu transaksi.
        // Satuan: gram bulat. Rasio tetap 1 kredit = 1 gram; minimum 50 gram.
        Schema::create('maggot_redemptions', function (Blueprint $table) {
            $table->id();
            $table->string('redemption_code', 20)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('batch_id')->constrained('maggot_batches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('maggot_products')->restrictOnDelete();
            $table->unsignedInteger('grams');
            $table->decimal('credit_used', 15, 3);
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('redeemed_at');
            $table->text('reverse_reason')->nullable();
            $table->timestamps();

            $table->index('customer_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maggot_redemptions');
    }
};
