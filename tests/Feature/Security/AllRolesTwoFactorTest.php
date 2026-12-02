<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Modules\IdentityAccess\Models\Role;
use App\Modules\IdentityAccess\Services\TwoFactorService;
use Database\Seeders\RoleSeeder;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AllRolesTwoFactorTest extends TestCase
{
    use CreatesUsers;

    private const SEMUA_ROLE = [
        'super_admin', 'admin_operasional', 'petugas_pemilahan', 'petugas_bank_sampah', 'operator_maggot',
        'operator_lele', 'petugas_residu', 'bendahara', 'petugas_kemitraan', 'nasabah',
    ];

    public function test_semua_role_wajib_2fa_dan_sesi_maksimal_10_menit(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertGreaterThanOrEqual(10, Role::count());
        $this->assertSame(0, Role::where('requires_two_factor', false)->count());
        $this->assertSame(0, Role::where('session_timeout_minutes', '>', 10)->count());
    }

    public function test_layanan_2fa_menganggap_semua_akun_wajib(): void
    {
        $this->assertTrue(app(TwoFactorService::class)->isRequiredFor(new User));
    }

    public function test_role_berhak_istimewa_tetap_tiga_role(): void
    {
        $this->assertEqualsCanonicalizing(
            ['super_admin', 'admin_operasional', 'bendahara'],
            Role::PRIVILEGED_CODES
        );
    }

    public function test_login_web_semua_role_belum_verifikasi_diarahkan_ke_halaman_kode(): void
    {
        $this->seedBase();
        $this->withoutVite();

        foreach (self::SEMUA_ROLE as $role) {
            $this->actingAs($this->makeUser($role))
                ->get('/dashboard')
                ->assertRedirect(route('two-factor.show'));
        }
    }
}
