<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\FinanceCategory;
use App\Modules\IdentityAccess\Models\Role;
use Database\Seeders\FinanceSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait CreatesUsers
{
    public const PASSWORD = 'Rahasia-Tes-2026';

    /** Role, izin, rekening kas, dan kategori keuangan (seeder aman diulang). */
    protected function seedBase(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(FinanceSeeder::class);
    }

    protected function makeUser(string $roleCode, array $attributes = []): User
    {
        $role = Role::where('code', $roleCode)->firstOrFail();
        $suffix = Str::lower(Str::random(6));

        $user = User::create([
            'name' => $attributes['name'] ?? "Tes {$roleCode} {$suffix}",
            'username' => $attributes['username'] ?? "{$roleCode}_{$suffix}",
            'email' => $attributes['email'] ?? "{$roleCode}.{$suffix}@example.test",
            'password' => $attributes['password'] ?? self::PASSWORD,
        ]);

        $user->forceFill([
            'status' => $attributes['status'] ?? 'active',
            'primary_role_id' => $role->id,
            'must_change_password' => $attributes['must_change_password'] ?? false,
        ])->save();

        $user->roles()->attach($role->id);

        return $user->fresh();
    }

    protected function cashAccountId(): int
    {
        return (int) CashAccount::where('code', 'KAS-UTAMA')->value('id');
    }

    protected function categoryId(string $code): int
    {
        return (int) FinanceCategory::where('code', $code)->value('id');
    }

    /** Pastikan $fn ditolak dengan ValidationException pada kunci $key. */
    protected function assertRejected(callable $fn, string $key): ValidationException
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());

            return $e;
        }

        $this->fail('Seharusnya ditolak dengan ValidationException, tetapi berhasil.');
    }
}
