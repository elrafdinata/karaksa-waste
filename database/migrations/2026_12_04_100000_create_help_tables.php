<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('help_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('help_categories');
            // faq, guide, tutorial
            $table->string('type', 20);
            $table->string('title', 200);
            $table->string('summary', 300)->nullable();
            $table->text('body')->nullable();
            // all atau kode role (mis. operator_maggot): hanya role itu yang melihat.
            $table->string('audience', 40)->default('all');
            $table->string('video_url', 500)->nullable();
            // Penanda tutorial pengenalan pertama kali (first_use). Satu artikel saja.
            $table->string('tour_key', 30)->nullable()->unique();
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'audience']);
            $table->index('title');
        });

        Schema::create('help_article_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('help_articles')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title', 200);
            $table->text('body');
            // Gambar langkah disimpan sebagai dokumen arsip.
            $table->foreignId('document_id')->nullable()->constrained('documents');

            $table->index(['article_id', 'position']);
        });

        Schema::create('help_tutorial_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tutorial_key', 30);
            // completed atau skipped
            $table->string('status', 20);
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'tutorial_key']);
        });

        Schema::create('ticket_help_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets');
            $table->foreignId('article_id')->constrained('help_articles');
            $table->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['ticket_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_help_articles');
        Schema::dropIfExists('help_tutorial_progress');
        Schema::dropIfExists('help_article_steps');
        Schema::dropIfExists('help_articles');
        Schema::dropIfExists('help_categories');
    }
};
