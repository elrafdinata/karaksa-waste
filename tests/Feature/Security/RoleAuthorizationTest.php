<?php

namespace Tests\Feature\Security;

use App\Modules\Finance\Models\CashLedgerEntry;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Services\CashTransactionManager;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/** Hak akses per role di server (bukan hanya tombol yang disembunyikan). */
class RoleAuthorizationTest extends TestCase
{
    use CreatesUsers;

    private const SEMUA_ROLE = [
        'super_admin', 'admin_operasional', 'petugas_pemilahan', 'petugas_bank_sampah', 'operator_maggot',
        'operator_lele', 'petugas_residu', 'bendahara', 'petugas_kemitraan', 'nasabah',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->withoutVite();
    }

    /** Role dengan 2FA dianggap sudah verifikasi pada sesi ini. */
    private function loginAs(\App\Models\User $user): static
    {
        return $this->actingAs($user)->withSession(['two_factor_verified' => true]);
    }

    /** @return array<string, array{0: string, 1: list<string>}> halaman => role yang BOLEH */
    public static function halamanProvider(): array
    {
        return [
            'keuangan' => ['/keuangan', ['super_admin', 'admin_operasional', 'bendahara']],
            'bank sampah saldo' => ['/bank-sampah/saldo', ['super_admin', 'admin_operasional', 'petugas_bank_sampah', 'bendahara']],
            'kemitraan' => ['/kemitraan', ['super_admin', 'admin_operasional', 'petugas_kemitraan', 'bendahara']],
            'pengguna' => ['/users', ['super_admin', 'admin_operasional']],
            'log audit' => ['/audit-logs', ['super_admin']],
        ];
    }

    #[DataProvider('halamanProvider')]
    public function test_halaman_hanya_untuk_role_berizin(string $uri, array $allowed): void
    {
        foreach (self::SEMUA_ROLE as $role) {
            $status = $this->loginAs($this->makeUser($role))->get($uri)->getStatusCode();

            if (in_array($role, $allowed, true)) {
                $this->assertNotSame(403, $status, "Role {$role} seharusnya boleh membuka {$uri}.");
            } else {
                $this->assertSame(403, $status, "Role {$role} seharusnya DITOLAK (403) di {$uri}, tetapi status {$status}.");
            }
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        foreach (['/keuangan', '/users', '/audit-logs', '/bank-sampah/saldo', '/dashboard'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_akun_nonaktif_tidak_memiliki_izin_apa_pun(): void
    {
        $inactive = $this->makeUser('bendahara', ['status' => 'inactive']);

        $this->loginAs($inactive)->get('/keuangan')->assertForbidden();
    }

    public function test_role_tanpa_izin_approve_tidak_bisa_menyetujui_lewat_http(): void
    {
        $maker = $this->makeUser('bendahara');
        $transaction = app(CashTransactionManager::class)->request($maker, [
            'cash_account_id' => $this->cashAccountId(),
            'category_id' => $this->categoryId('MASUK_LAIN'),
            'amount' => '50000',
            'occurred_on' => now()->toDateString(),
            'description' => 'Tes',
        ], 'kunci-http-1');

        // admin_operasional hanya boleh MELIHAT keuangan.
        $this->loginAs($this->makeUser('admin_operasional'))
            ->post("/keuangan/transaksi/{$transaction->id}/setujui")
            ->assertForbidden();

        $this->loginAs($this->makeUser('petugas_bank_sampah'))
            ->post("/keuangan/transaksi/{$transaction->id}/setujui")
            ->assertForbidden();

        $this->assertSame('pending', $transaction->fresh()->status);
        $this->assertSame(0, CashLedgerEntry::count());
    }

    public function test_pembuat_tidak_bisa_menyetujui_sendiri_lewat_http_tetapi_orang_lain_bisa(): void
    {
        $maker = $this->makeUser('bendahara');
        $checker = $this->makeUser('bendahara');
        $transaction = app(CashTransactionManager::class)->request($maker, [
            'cash_account_id' => $this->cashAccountId(),
            'category_id' => $this->categoryId('MASUK_LAIN'),
            'amount' => '50000',
            'occurred_on' => now()->toDateString(),
            'description' => 'Tes',
        ], 'kunci-http-2');

        $this->loginAs($maker)
            ->post("/keuangan/transaksi/{$transaction->id}/setujui")
            ->assertSessionHasErrors('transaction');
        $this->assertSame('pending', $transaction->fresh()->status);

        $this->loginAs($checker)
            ->post("/keuangan/transaksi/{$transaction->id}/setujui")
            ->assertSessionHasNoErrors();
        $this->assertSame('posted', $transaction->fresh()->status);
        $this->assertSame(1, CashLedgerEntry::count());
    }

    public function test_role_tanpa_izin_tidak_bisa_mengajukan_transaksi(): void
    {
        $this->loginAs($this->makeUser('petugas_pemilahan'))
            ->post('/keuangan/transaksi', [
                'cash_account_id' => $this->cashAccountId(),
                'category_id' => $this->categoryId('MASUK_LAIN'),
                'amount' => '1000',
                'occurred_on' => now()->toDateString(),
                'description' => 'Coba',
                'idempotency_key' => 'x',
            ])->assertForbidden();

        $this->assertSame(0, CashTransaction::count());
    }

    public function test_pengguna_dengan_password_sementara_dipaksa_ganti_password(): void
    {
        $user = $this->makeUser('petugas_bank_sampah', ['must_change_password' => true]);

        $this->loginAs($user)->get('/dashboard')->assertRedirect(route('password.change'));
    }

    public function test_role_wajib_2fa_belum_verifikasi_diarahkan_ke_halaman_kode(): void
    {
        $this->actingAs($this->makeUser('bendahara'))->get('/keuangan')->assertRedirect(route('two-factor.show'));
    }
}
