<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buku besar saldo rupiah nasabah (kewajiban sistem). Hanya ditambah, tidak diubah/dihapus.
        // Saldo saat ini = balance_after pada entri terakhir nasabah.
        Schema::create('customer_bank_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            // credit | debit | reversal | adjustment
            $table->string('entry_type', 20);
            // in (menambah saldo) | out (mengurangi saldo)
            $table->string('direction', 5);
            // Selalu positif; arah ditentukan kolom direction.
            $table->decimal('amount', 15, 2);
            $table->decimal('balance_after', 15, 2);
            // Contoh: bank_deposit, bank_payout.
            $table->string('reference_type', 30)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['customer_id', 'id']);
            // Pengaman idempotensi: satu referensi hanya boleh membentuk satu entri per jenis.
            $table->unique(['reference_type', 'reference_id', 'entry_type'], 'bank_ledger_reference_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_bank_ledger');
    }
};
