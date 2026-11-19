<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buku besar kredit maggot non-tunai nasabah (bukan uang, bukan stok fisik). Hanya ditambah.
        // Satuan kredit = gram maggot setara. Saldo = balance_after pada entri terakhir nasabah.
        Schema::create('customer_maggot_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            // credit | debit | reversal | adjustment
            $table->string('entry_type', 20);
            // in | out
            $table->string('direction', 5);
            $table->decimal('amount', 15, 3);
            $table->decimal('balance_after', 15, 3);
            // Contoh: organic_intake, maggot_redemption.
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['customer_id', 'id']);
            $table->unique(['reference_type', 'reference_id', 'entry_type'], 'maggot_ledger_reference_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_maggot_ledger');
    }
};
