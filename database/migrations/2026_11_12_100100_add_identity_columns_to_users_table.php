<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('name');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('status', 20)->default('active')->index()->after('password');
            $table->foreignId('primary_role_id')->nullable()->after('status')
                ->constrained('roles')->restrictOnDelete();
            $table->string('locale', 5)->default('id')->after('primary_role_id');
            $table->string('theme', 10)->default('light')->after('locale');
            $table->boolean('two_factor_enabled')->default(false)->after('theme');
            $table->boolean('must_change_password')->default(false)->after('two_factor_enabled');
            $table->timestamp('last_login_at')->nullable()->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('primary_role_id');
            $table->dropUnique(['username']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'username', 'phone', 'status', 'locale', 'theme',
                'two_factor_enabled', 'must_change_password', 'last_login_at',
            ]);
        });
    }
};
