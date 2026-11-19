<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mutasi sisa dana antar alokasi pada sumber dana yang sama. Bukan pendapatan baru dan tidak menyentuh kas.
        Schema::create('fund_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('transfer_code', 20)->unique();
            $table->foreignId('fund_source_id')->constrained('fund_sources')->restrictOnDelete();
            $table->foreignId('from_allocation_id')->constrained('fund_allocations')->restrictOnDelete();
            $table->foreignId('to_allocation_id')->constrained('fund_allocations')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('agreement_number', 100)->nullable();
            $table->text('reason');
            // pending | approved | rejected | cancelled
            $table->string('status', 20)->default('pending');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['from_allocation_id', 'status']);
            $table->index(['to_allocation_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_transfers');
    }
};
