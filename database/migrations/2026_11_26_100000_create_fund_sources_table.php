<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sumber dana dari dukungan uang mitra yang sudah masuk buku kas. Bukan pendapatan baru:
        // kasnya sudah dicatat lewat "Catat ke kas"; tabel ini hanya mengatur peruntukan dana.
        Schema::create('fund_sources', function (Blueprint $table) {
            $table->id();
            $table->string('source_code', 20)->unique();
            $table->foreignId('partner_support_id')->constrained('partner_supports')->restrictOnDelete();
            $table->string('name', 150);
            // Dana terikat tidak dialihkan otomatis.
            $table->boolean('restricted')->default(true);
            $table->text('restriction_terms')->nullable();
            // Sisa dana boleh dialihkan antar alokasi bila perjanjian mengizinkan.
            $table->boolean('transfer_allowed')->default(false);
            $table->string('agreement_number', 100)->nullable();
            $table->date('received_on');
            // Salinan nominal dukungan saat dijadikan sumber dana.
            $table->decimal('total_amount', 15, 2);
            // active | cancelled
            $table->string('status', 20)->default('active');
            $table->text('cancel_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_sources');
    }
};
