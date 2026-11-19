<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Permintaan penarikan saldo. Permintaan pending/approved TIDAK mengurangi saldo;
        // saldo baru berkurang saat dibayar (lihat bank_payouts dan customer_bank_ledger).
        Schema::create('bank_withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 20)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            // pending | approved | rejected | paid | cancelled
            $table->string('status', 20)->default('pending');
            // Perlindungan klik ganda/retry: satu kunci hanya boleh membentuk satu permintaan.
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            // Catatan permintaan, atau alasan penolakan/pembatalan.
            $table->text('review_note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_withdrawal_requests');
    }
};
