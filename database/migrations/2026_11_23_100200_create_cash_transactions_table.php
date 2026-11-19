<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pusat transaksi kas ("transaction hub"). Transaksi terkonfirmasi tidak dihapus; koreksi lewat reversal.
        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 20)->unique();
            $table->foreignId('cash_account_id')->constrained('cash_accounts')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('finance_categories')->restrictOnDelete();
            // in | out
            $table->string('direction', 10);
            $table->decimal('amount', 15, 2);
            $table->date('occurred_on');
            $table->string('description', 255);
            $table->string('counterparty', 150)->nullable();
            $table->string('payment_reference', 100)->nullable();
            // Asal transaksi: maggot_sale | fish_sale | bank_payout (null = transaksi manual).
            $table->string('source_type', 30)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            // pending | posted | rejected | cancelled | reversed
            $table->string('status', 20);
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->text('reverse_reason')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['source_type', 'source_id']);
            $table->index('occurred_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_transactions');
    }
};
