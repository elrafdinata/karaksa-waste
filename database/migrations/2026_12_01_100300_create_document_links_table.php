<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents');
            // Jenis data yang ditautkan (partner, purchase, dst.) dan id-nya.
            $table->string('link_type', 30);
            $table->unsignedBigInteger('link_id');
            // Salinan kode dan nama saat ditautkan, agar tetap terbaca.
            $table->string('link_label', 200);
            $table->string('note', 300)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['document_id', 'link_type', 'link_id']);
            $table->index(['link_type', 'link_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_links');
    }
};
