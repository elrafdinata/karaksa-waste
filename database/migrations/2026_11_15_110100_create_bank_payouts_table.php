<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembayaran aktual atas permintaan penarikan yang disetujui.
        Schema::create('bank_payouts', function (Blueprint $table) {
            $table->id();
            // unique: satu permintaan hanya boleh dibayar satu kali.
            $table->foreignId('withdrawal_request_id')->unique()->constrained('bank_withdrawal_requests')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->string('payment_reference', 100);
            $table->unsignedBigInteger('customer_bank_ledger_id')->nullable()->unique();
            // Diisi saat modul Keuangan (buku kas) tersedia; payout ini yang akan dihubungkan ke kas keluar.
            $table->unsignedBigInteger('cash_transaction_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_payouts');
    }
};
