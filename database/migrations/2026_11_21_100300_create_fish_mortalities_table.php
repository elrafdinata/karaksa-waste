<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fish_mortalities', function (Blueprint $table) {
            $table->id();
            $table->string('mortality_code', 20)->unique();
            $table->foreignId('pond_id')->constrained('fish_ponds')->restrictOnDelete();
            $table->date('occurred_on');
            $table->unsignedInteger('dead_count');
            $table->text('reason');
            $table->boolean('is_estimate')->default(false);
            // recorded | reversed
            $table->string('status', 20)->default('recorded');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reverse_reason')->nullable();
            $table->timestamps();

            $table->index('pond_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fish_mortalities');
    }
};
