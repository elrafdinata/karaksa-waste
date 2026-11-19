<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menghubungkan pemakaian pakan maggot ke kolam lele. Kolom destination (teks) tetap dipakai
        // sebagai salinan nama tujuan dan untuk tujuan non-kolam.
        Schema::table('maggot_stock_outs', function (Blueprint $table) {
            $table->foreignId('pond_id')->nullable()->after('destination')->constrained('fish_ponds')->restrictOnDelete();
            $table->index('pond_id');
        });
    }

    public function down(): void
    {
        Schema::table('maggot_stock_outs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pond_id');
        });
    }
};
