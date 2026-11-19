<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kategori transaksi kas. direction menentukan arah: in (masuk) atau out (keluar).
        Schema::create('finance_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            // in | out
            $table->string('direction', 10);
            // Kategori sistem dipakai otomatis oleh tombol "Catat ke kas" dan tidak dapat dinonaktifkan.
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('direction');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_categories');
    }
};
