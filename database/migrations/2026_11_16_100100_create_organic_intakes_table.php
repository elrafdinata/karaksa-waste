<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Intake organik: satu item intake bertujuan organik = satu baris. Operator Maggot mengonfirmasi
        // berat yang diterima; kredit maggot terbentuk hanya untuk sumber nasabah, saat dikonfirmasi.
        Schema::create('organic_intakes', function (Blueprint $table) {
            $table->id();
            $table->string('organic_code', 20)->unique();
            // Kosong bila sumber bukan nasabah (umum/mitra): tidak ada kredit.
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('waste_intake_item_id')->unique()->constrained('waste_intake_items')->restrictOnDelete();
            $table->decimal('accepted_weight', 10, 3)->nullable();
            $table->foreignId('conversion_rule_id')->nullable()->constrained('maggot_conversion_rules')->restrictOnDelete();
            $table->decimal('credit_amount', 15, 3)->nullable();
            // pending | confirmed | rejected | cancelled | reversed
            $table->string('status', 20)->default('pending');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organic_intakes');
    }
};
