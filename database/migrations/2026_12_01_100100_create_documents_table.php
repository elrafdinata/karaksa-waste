<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_code', 30)->unique();
            $table->foreignId('category_id')->constrained('document_categories');
            $table->string('title', 200);
            $table->date('document_date');
            $table->text('description')->nullable();
            // staff = semua staf yang punya izin lihat arsip; restricted = pengunggah dan pengelola arsip saja.
            $table->string('access_scope', 20)->default('staff');
            // Versi yang berlaku. Tanpa foreign key agar tidak melingkar dengan document_versions.
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            // Dokumen tidak dihapus: hanya diarsipkan (disembunyikan) dengan alasan.
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('archive_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['category_id', 'document_date']);
            $table->index('archived_at');
            $table->index('title');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
