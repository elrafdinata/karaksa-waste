<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 30)->unique();
            // Nasabah pelapor (bila ada). Selama portal nasabah belum ada, petugas mencatat atas nama nasabah.
            $table->foreignId('customer_id')->nullable()->constrained('customers');
            $table->string('reporter_name', 150)->nullable();
            $table->string('category', 30);
            $table->string('module', 30)->default('general');
            $table->string('subject', 200);
            $table->text('description');
            // baru, diproses, menunggu_informasi, selesai, ditolak
            $table->string('status', 30)->default('baru');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->string('reject_reason', 500)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['module', 'status']);
            $table->index('assigned_to');
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets');
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('message');
            // Catatan internal tidak akan terlihat oleh nasabah saat portalnya ada.
            $table->boolean('is_internal')->default(false);
            $table->timestamp('created_at')->nullable();

            $table->index(['ticket_id', 'id']);
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets');
            $table->foreignId('message_id')->nullable()->constrained('ticket_messages');
            $table->foreignId('document_id')->constrained('documents');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['ticket_id', 'document_id']);
        });

        // Hanya ditambah: setiap perubahan status dan penugasan.
        Schema::create('ticket_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets');
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 1000)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['ticket_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_status_histories');
        Schema::dropIfExists('ticket_attachments');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
    }
};
