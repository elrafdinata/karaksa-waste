<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_code', 30)->unique();
            $table->foreignId('request_id')->constrained('purchase_requests');
            $table->string('vendor', 150);
            $table->date('purchased_on');
            $table->decimal('total_amount', 14, 2);
            // recorded | cancelled
            $table->string('status', 20)->default('recorded');
            $table->string('evidence_note', 255)->nullable();
            // Diisi tombol "Catat ke kas" (pengeluaran kas). Persetujuan atau pembelian saja tidak menyentuh kas.
            $table->foreignId('cash_transaction_id')->nullable()->constrained('cash_transactions');
            $table->text('cancel_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['request_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
