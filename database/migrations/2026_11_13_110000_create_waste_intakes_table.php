<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Intake = titik awal alur material (Spesifikasi 4.2).
        // draft -> confirmed. Intake confirmed tidak diubah/dihapus; koreksi lewat
        // pembatalan (cancelled) dengan alasan dan audit.
        Schema::create('waste_intakes', function (Blueprint $table) {
            $table->id();
            $table->string('intake_code', 20)->unique();
            // Kosong untuk sumber non-nasabah.
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            // customer | general | partner
            $table->string('source_type', 20);
            $table->string('source_name', 150)->nullable();
            $table->timestamp('received_at');
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            // draft | confirmed | cancelled
            $table->string('status', 20)->default('draft');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_intakes');
    }
};
