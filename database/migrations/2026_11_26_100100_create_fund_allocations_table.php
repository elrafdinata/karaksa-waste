<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pembagian dana ke modul tujuan. Sisa alokasi dihitung dari alokasi, mutasi disetujui, dan penggunaan (tidak disimpan).
        Schema::create('fund_allocations', function (Blueprint $table) {
            $table->id();
            $table->string('allocation_code', 20)->unique();
            $table->foreignId('fund_source_id')->constrained('fund_sources')->restrictOnDelete();
            $table->string('module', 30);
            $table->decimal('amount', 15, 2);
            $table->string('purpose', 255)->nullable();
            // active | cancelled
            $table->string('status', 20)->default('active');
            $table->text('cancel_reason')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['fund_source_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_allocations');
    }
};
