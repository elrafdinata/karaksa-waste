<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Penggunaan dana: menautkan pengeluaran kas yang sudah tercatat ke satu alokasi (tanpa input uang ulang).
        Schema::create('fund_usages', function (Blueprint $table) {
            $table->id();
            $table->string('usage_code', 20)->unique();
            $table->foreignId('allocation_id')->constrained('fund_allocations')->restrictOnDelete();
            $table->foreignId('cash_transaction_id')->constrained('cash_transactions')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('purpose', 255)->nullable();
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->text('reverse_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['allocation_id', 'status']);
            $table->index('cash_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_usages');
    }
};
