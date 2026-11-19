<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Setoran Bank Sampah: satu item intake (bertujuan bank_sampah, sumber nasabah) = satu setoran.
        // Saldo baru bertambah saat setoran diverifikasi (lewat customer_bank_ledger).
        Schema::create('bank_deposits', function (Blueprint $table) {
            $table->id();
            $table->string('deposit_code', 20)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            // unique: satu item intake tidak boleh membentuk dua setoran.
            $table->foreignId('waste_intake_item_id')->unique()->constrained('waste_intake_items')->restrictOnDelete();
            // Kosong bila tarif belum diatur saat intake dikonfirmasi (setoran tidak dapat diverifikasi).
            $table->decimal('amount', 15, 2)->nullable();
            // pending | verified | cancelled | reversed
            $table->string('status', 20)->default('pending');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_deposits');
    }
};
