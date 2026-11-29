<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_loans', function (Blueprint $table) {
            $table->id();
            $table->string('loan_code', 30)->unique();
            $table->foreignId('asset_id')->constrained('inventory_assets');
            $table->string('borrower_name', 100);
            $table->timestamp('checkout_at');
            $table->date('expected_return_on');
            $table->timestamp('returned_at')->nullable();
            $table->string('condition_before', 20);
            $table->string('condition_after', 20)->nullable();
            // loaned | returned
            $table->string('status', 20)->default('loaned');
            $table->text('notes')->nullable();
            $table->text('return_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_loans');
    }
};
