<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('service_category', 30);
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            // Intake pemilahan yang dinilai (opsional). Tanpa foreign key; hanya rujukan.
            $table->unsignedBigInteger('related_intake_id')->nullable();
            // published atau hidden (disembunyikan pengelola dengan alasan; tidak dihitung statistik).
            $table->string('status', 20)->default('published');
            $table->string('hidden_reason', 500)->nullable();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->text('follow_up_note')->nullable();
            $table->foreignId('followed_up_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('followed_up_at')->nullable();
            // Petugas yang mencatat atas nama nasabah (portal nasabah belum ada).
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['service_category', 'status']);
            $table->index(['customer_id', 'service_category']);
            $table->index('created_at');
            $table->unique('related_intake_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_reviews');
    }
};
