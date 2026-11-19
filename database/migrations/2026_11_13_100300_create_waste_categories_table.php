<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waste_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 100);
            // bernilai | organik | residu | b3_khusus (menentukan tujuan default).
            $table->string('classification', 20);
            $table->string('unit', 10)->default('kg');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('classification');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waste_categories');
    }
};
