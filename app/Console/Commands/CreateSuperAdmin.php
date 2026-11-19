<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Modules\IdentityAccess\Models\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = 'karaksa:create-super-admin';

    protected $description = 'Membuat akun Super Admin pertama (password diketik langsung, tidak disimpan di file).';

    public function handle(): int
    {
        $role = Role::where('code', 'super_admin')->first();

        if (! $role) {
            $this->error('Role super_admin belum ada. Jalankan dulu: php artisan db:seed --class=RoleSeeder');

            return self::FAILURE;
        }

        if ($role->users()->exists()) {
            $this->error('Super Admin sudah ada. Perintah ini hanya untuk akun pertama.');

            return self::FAILURE;
        }

        $name = $this->ask('Nama lengkap');
        $username = $this->ask('Username (huruf kecil, angka, titik, garis bawah)');
        $email = $this->ask('Email');
        $password = $this->secret('Password (min. 10 karakter, wajib huruf dan angka)');
        $confirmation = $this->secret('Ulangi password');

        $validator = Validator::make(
            [
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $confirmation,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._]+$/', 'unique:users,username'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:10', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $username, $email, $password, $role) {
            $user = new User();
            $user->fill([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
            ]);
            // Kolom sensitif sengaja diisi lewat forceFill, bukan mass assignment biasa.
            $user->forceFill([
                'status' => 'active',
                'primary_role_id' => $role->id,
                'email_verified_at' => now(),
            ])->save();

            $user->roles()->attach($role->id);
        });

        $this->info('Super Admin berhasil dibuat: '.$username);
        $this->line('Catatan: 2FA wajib untuk Super Admin dan akan diaktifkan saat fitur login dibangun.');

        return self::SUCCESS;
    }
}
