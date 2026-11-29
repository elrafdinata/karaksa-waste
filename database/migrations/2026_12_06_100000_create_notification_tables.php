<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu baris per penerima. Disebut user_notifications agar tidak bentrok dengan tabel bawaan Laravel.
        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Modul asal: tickets, announcements, reviews, finance, inventory, waste_bank, system
            $table->string('category', 30);
            // info, warning, critical
            $table->string('priority', 10)->default('info');
            $table->string('title', 200);
            $table->string('body', 500)->nullable();
            // Tautan dalam aplikasi (jalur relatif, mis. /pengaduan/5).
            $table->string('url', 300)->nullable();
            // Pengelompokan: notifikasi belum dibaca dengan kunci sama digabung dan dihitung.
            $table->string('group_key', 80)->nullable();
            $table->unsignedSmallInteger('count')->default(1);
            // Asal peristiwa, dipakai menarik kembali notifikasi (mis. pengumuman ditarik).
            $table->string('source_type', 30)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            // Notifikasi terjadwal (pengumuman terbit nanti) tampil mulai available_at, tanpa penjadwal.
            $table->dateTime('available_at');
            $table->dateTime('expires_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'read_at', 'available_at']);
            $table->index(['user_id', 'group_key']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('category', 30);
            $table->boolean('in_app')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'category']);
        });

        // Catatan pengiriman: delivered atau suppressed (dimatikan pengguna lewat preferensi).
        Schema::create('notification_delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('notification_id')->nullable()->constrained('user_notifications')->nullOnDelete();
            $table->string('category', 30);
            $table->string('priority', 10);
            $table->string('channel', 10)->default('in_app');
            $table->string('status', 12);
            $table->string('title', 200);
            $table->timestamp('created_at')->nullable();

            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('search_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('query', 100);
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_histories');
        Schema::dropIfExists('notification_delivery_logs');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('user_notifications');
    }
};
