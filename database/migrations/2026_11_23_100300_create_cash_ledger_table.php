<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buku besar kas: hanya-tambah. Saldo rekening = balance_after baris terakhir rekening itu.
        Schema::create('cash_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->foreignId('cash_transaction_id')->constrained('cash_transactions')->restrictOnDelete();
            // posting | reversal
            $table->string('entry_type', 20);
            // in | out
            $table->string('direction', 10);
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            $table->string('reason', 255)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            // Satu transaksi hanya boleh punya satu posting dan satu reversal.
            $table->unique(['cash_transaction_id', 'entry_type']);
            $table->index(['cash_account_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_ledger');
    }
};
