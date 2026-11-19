<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nomor urut kode (NSB-2026-0001, INT-2026-000001, dst.).
        // Satu baris per awalan + tahun. Baris dikunci saat dipakai (lockForUpdate)
        // sehingga nomor tidak pernah dobel dan tidak pernah dipakai ulang.
        Schema::create('code_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 10);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['prefix', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('code_sequences');
    }
};
