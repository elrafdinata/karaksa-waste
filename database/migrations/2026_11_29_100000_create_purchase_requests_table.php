<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 30)->unique();
            $table->string('module', 30);
            $table->text('purpose');
            // pending | approved | rejected | cancelled | purchased | completed
            $table->string('status', 20)->default('pending');
            $table->text('cancel_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['module', 'status']);
        });

        Schema::create('purchase_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('purchase_requests');
            $table->foreignId('item_id')->constrained('inventory_items');
            $table->decimal('quantity', 14, 3);
            // Harga satuan perkiraan (Rp).
            $table->decimal('estimated_price', 14, 2)->default(0);
            $table->timestamps();

            $table->unique(['request_id', 'item_id']);
        });

        // Jejak keputusan persetujuan (hanya-tambah).
        Schema::create('purchase_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('purchase_requests');
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            // approve | reject
            $table->string('decision', 10);
            $table->text('reason')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_approvals');
        Schema::dropIfExists('purchase_request_items');
        Schema::dropIfExists('purchase_requests');
    }
};
