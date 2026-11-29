<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catatan kegiatan harian. Bukan transaksi resmi: hanya bisa ditautkan ke transaksi.
        Schema::create('operational_logs', function (Blueprint $table) {
            $table->id();
            $table->string('activity_code', 30)->unique();
            $table->string('module', 30);
            $table->dateTime('activity_at');
            $table->string('activity', 200);
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description');
            $table->text('result')->nullable();
            $table->text('issues')->nullable();
            $table->string('status', 20)->default('berjalan');
            $table->string('ref_type', 30)->nullable();
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('ref_label', 200)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('activity_at');
            $table->index(['module', 'status']);
        });

        Schema::create('operational_log_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('log_id')->constrained('operational_logs');
            $table->foreignId('document_id')->constrained('documents');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['log_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_log_attachments');
        Schema::dropIfExists('operational_logs');
    }
};
