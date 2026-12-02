<?php

namespace Tests\Feature\Views;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * Membuka halaman sungguhan dan memastikan tidak ada galat server (5xx). Menangkap kesalahan
 * yang baru muncul saat halaman dirender: variabel hilang, relasi salah, layout rusak, dan sejenisnya.
 */
class PageRenderTest extends TestCase
{
    use CreatesUsers;

    private const SEMUA_ROLE = [
        'super_admin', 'admin_operasional', 'petugas_pemilahan', 'petugas_bank_sampah', 'operator_maggot',
        'operator_lele', 'petugas_residu', 'bendahara', 'petugas_kemitraan', 'nasabah',
    ];

    /** Alamat berkas unduhan (PDF/Excel/CSV) dikecualikan; cukup diuji lewat tes ekspor tersendiri. */
    private const BUKAN_HALAMAN = '#(ekspor|export|unduh|download|pdf|xlsx|csv|logout|two-factor|storage|sanctum)#i';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->withoutVite();
    }

    private function loginAs(User $user): static
    {
        return $this->actingAs($user)->withSession(['two_factor_verified' => true]);
    }

    /** @return array<string, array{0: string}> */
    public static function roleProvider(): array
    {
        $rows = [];
        foreach (self::SEMUA_ROLE as $role) {
            $rows[$role] = [$role];
        }

        return $rows;
    }

    /** @return list<string> alamat GET tanpa parameter yang merupakan halaman web biasa */
    private function halamanTanpaParameter(): array
    {
        $uris = [];

        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }

            $uri = $route->uri();

            if (str_contains($uri, '{') || str_starts_with($uri, 'api/') || str_starts_with($uri, '_') || $uri === 'up') {
                continue;
            }

            if (in_array($uri, ['/', 'login', 'forgot-password'], true) || preg_match(self::BUKAN_HALAMAN, $uri)) {
                continue;
            }

            $uris[] = '/'.ltrim($uri, '/');
        }

        sort($uris);

        return array_values(array_unique($uris));
    }

    /** @return list<string> */
    private function galat(User $user, array $uris): array
    {
        $bad = [];

        foreach ($uris as $uri) {
            $response = $this->loginAs($user)->get($uri);
            $status = $response->getStatusCode();

            if ($status >= 500) {
                $why = ($response->baseResponse->exception ?? null)?->getMessage() ?? 'tanpa pesan';
                $bad[] = "GET {$uri} -> {$status}: ".mb_substr($why, 0, 200);
            }
        }

        return $bad;
    }

    #[DataProvider('roleProvider')]
    public function test_dashboard_tampil_untuk_setiap_role(string $role): void
    {
        $response = $this->loginAs($this->makeUser($role))->get('/dashboard');

        $response->assertOk();
        $response->assertSee('kw-progress', false);   // layout baru ikut termuat
        $response->assertSee('KARAKSA WASTE');
    }

    public function test_ada_cukup_banyak_halaman_yang_diperiksa(): void
    {
        $this->assertGreaterThan(60, count($this->halamanTanpaParameter()));
    }

    public function test_semua_halaman_tanpa_parameter_tidak_galat_untuk_super_admin(): void
    {
        $bad = $this->galat($this->makeUser('super_admin'), $this->halamanTanpaParameter());

        $this->assertSame([], $bad, "Halaman yang galat server:\n".implode("\n", $bad));
    }

    #[DataProvider('roleOperasionalProvider')]
    public function test_halaman_tidak_galat_untuk_role_operasional(string $role): void
    {
        $bad = $this->galat($this->makeUser($role), $this->halamanTanpaParameter());

        $this->assertSame([], $bad, "Halaman yang galat server untuk {$role}:\n".implode("\n", $bad));
    }

    /** @return array<string, array{0: string}> */
    public static function roleOperasionalProvider(): array
    {
        return [
            'admin_operasional' => ['admin_operasional'],
            'bendahara' => ['bendahara'],
            'petugas_bank_sampah' => ['petugas_bank_sampah'],
        ];
    }

    public function test_halaman_depan_dan_halaman_galat_tampil(): void
    {
        // Login web ditutup: halaman depan dan halaman lupa password tetap tampil, /login dialihkan ke halaman depan.
        $this->get('/')->assertOk();
        $this->get('/login')->assertRedirect('/');
        $this->get('/forgot-password')->assertOk();

        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('404');

        $this->loginAs($this->makeUser('bendahara'))->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('404');
    }

    public function test_tamu_ke_halaman_dalam_diarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }
}
