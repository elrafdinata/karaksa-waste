<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rencana anggaran per modul per tahun. Hanya informasi pembanding terhadap alokasi dana.
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->string('module', 30);
            $table->unsignedSmallInteger('year');
            $table->decimal('amount', 15, 2);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['module', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
