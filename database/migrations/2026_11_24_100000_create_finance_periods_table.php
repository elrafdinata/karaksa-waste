<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Periode keuangan bulanan. Baris dibuat saat periode pertama kali ditutup dan tidak dihapus;
        // membuka kembali hanya mengubah status ke open (riwayat lengkap ada di log audit).
        Schema::create('finance_periods', function (Blueprint $table) {
            $table->id();
            // Format YYYY-MM.
            $table->string('period', 7)->unique();
            // closed | open (open = pernah ditutup lalu dibuka kembali)
            $table->string('status', 10);
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->text('close_note')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reopened_at')->nullable();
            $table->text('reopen_reason')->nullable();
            // Ringkasan dan hasil rekonsiliasi saat ditutup.
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_periods');
    }
};
