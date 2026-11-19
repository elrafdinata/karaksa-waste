<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Perjanjian kemitraan dengan satu mitra.
        Schema::create('partnerships', function (Blueprint $table) {
            $table->id();
            $table->string('partnership_code', 20)->unique();
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            // umum | bank_sampah | maggot | lele | residu | inventaris | keuangan
            $table->string('module', 30);
            // uang | barang | jasa | sponsor | operasional | campuran
            $table->string('support_type', 30);
            $table->string('agreement_number', 100)->nullable();
            $table->text('agreement_summary')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            // active | ended | cancelled
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partnerships');
    }
};
