<?php

namespace Tests\Feature\Security;

use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

/**
 * Audit otomatis SEMUA route terdaftar. Bila kelak ada route baru tanpa login atau tanpa izin,
 * tes ini gagal dan menyebut route-nya, jadi lubang tidak lolos tanpa disadari.
 */
class RouteProtectionTest extends TestCase
{
    /** Boleh diakses tanpa login (halaman masuk, lupa password, ping, health check). */
    private const PUBLIC_URIS = [
        '/', 'login', 'forgot-password', 'reset-password', 'reset-password/{token}', 'locale',
        'up', 'api/v1/ping', 'api/v1/auth/login',
        // Versi APK terbaru (publik, hanya-baca; isinya sama dengan tombol unduh di halaman login).
        'api/v1/app/version',
        // Masuk otomatis dari aplikasi Android: sengaja publik karena penggantinya adalah tiket sekali pakai
        // (60 detik, acak 64 karakter, dari token penuh). Dijaga oleh AppLoginTest.
        'app-login',
        // Ringkasan agregat untuk halaman depan (tanpa data pribadi); dijaga LandingTest.
        'ringkasan-publik',
        // Toko publik: stok agregat tanpa data pembeli; dijaga ShopTest.
        'toko', 'toko/stok',
        // Lupa password dari aplikasi (kode email, dibatasi throttle); dijaga ApiPasswordResetTest.
        'api/v1/auth/forgot', 'api/v1/auth/forgot/verify', 'api/v1/auth/forgot/reset',
    ];

    /** Cukup login (tanpa izin modul) karena isinya milik pengguna sendiri atau memfilter sendiri. */
    private const LOGIN_ONLY_NAMES = [
        'logout', 'dashboard', 'welcome', 'password.change', 'password.update', 'session.keep-alive',
        'sessions.index', 'sessions.destroy-others', 'sessions.destroy',
        'two-factor.show', 'two-factor.verify', 'two-factor.resend',
        'search.index', 'search.suggest', 'search.history.clear',
    ];

    /** Kata pada alamat yang berarti mengubah data; tidak boleh lewat GET. */
    private const MUTATING_WORDS = ['setujui', 'tolak', 'reversal', 'hapus', 'batalkan', 'bayar', 'tutup', 'buka', 'konfirmasi', 'verifikasi', 'arsipkan', 'pulihkan'];

    /**
     * GET yang sengaja boleh mengandung kata pengubah. "buka" di notifikasi berarti MEMBUKA:
     * hanya menandai notifikasi milik sendiri sudah dibaca lalu mengalihkan ke alamat internal (bukan open redirect).
     */
    private const GET_EXCEPTIONS = ['notifications.open'];

    /** @return list<array{route: Route, uri: string, name: ?string, methods: list<string>, mw: list<string>}> */
    private function routes(): array
    {
        /** @var Router $router */
        $router = app('router');
        $rows = [];

        foreach (RouteFacade::getRoutes() as $route) {
            $uri = $route->uri();

            // Route bawaan framework/paket (penyimpanan lokal, dsb.) bukan buatan aplikasi.
            if (str_starts_with($uri, 'storage/') || str_starts_with($uri, '_') || str_starts_with($uri, 'sanctum/')) {
                continue;
            }

            $rows[] = [
                'route' => $route,
                'uri' => $uri,
                'name' => $route->getName(),
                'methods' => array_values(array_diff($route->methods(), ['HEAD'])),
                'mw' => array_map(fn ($m) => is_string($m) ? $m : 'closure', $router->gatherRouteMiddleware($route)),
            ];
        }

        return $rows;
    }

    private function has(array $mw, string $needle): bool
    {
        foreach ($mw as $m) {
            if (str_contains($m, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function label(array $r): string
    {
        return implode('|', $r['methods']).' /'.ltrim($r['uri'], '/');
    }

    public function test_ada_cukup_banyak_route_yang_diperiksa(): void
    {
        $this->assertGreaterThan(250, count($this->routes()), 'Daftar route tidak terbaca utuh.');
    }

    public function test_semua_route_non_publik_mewajibkan_login(): void
    {
        $bad = [];

        foreach ($this->routes() as $r) {
            if (in_array($r['uri'], self::PUBLIC_URIS, true)) {
                continue;
            }

            if (! $this->has($r['mw'], 'Authenticate')) {
                $bad[] = $this->label($r);
            }
        }

        $this->assertSame([], $bad, "Route tanpa wajib login:\n".implode("\n", $bad));
    }

    public function test_semua_route_web_non_publik_punya_izin_modul_kecuali_daftar_login_saja(): void
    {
        $bad = [];

        foreach ($this->routes() as $r) {
            if (str_starts_with($r['uri'], 'api/') || in_array($r['uri'], self::PUBLIC_URIS, true)) {
                continue;
            }

            if (in_array($r['name'], self::LOGIN_ONLY_NAMES, true)) {
                continue;
            }

            if (! $this->has($r['mw'], 'Authorize')) {
                $bad[] = $this->label($r).' ('.($r['name'] ?? 'tanpa nama').')';
            }
        }

        $this->assertSame([], $bad, "Route tanpa pemeriksaan izin (can:):\n".implode("\n", $bad));
    }

    public function test_daftar_login_saja_tidak_berisi_nama_yang_sudah_tidak_ada(): void
    {
        $names = array_filter(array_column($this->routes(), 'name'));

        $this->assertSame([], array_values(array_diff(self::LOGIN_ONLY_NAMES, $names)));
    }

    public function test_route_api_terlindungi_memakai_sanctum_dan_pagar_akses(): void
    {
        $bad = [];

        foreach ($this->routes() as $r) {
            if (! str_starts_with($r['uri'], 'api/') || in_array($r['uri'], self::PUBLIC_URIS, true)) {
                continue;
            }

            if (! $this->has($r['mw'], 'Authenticate:sanctum')) {
                $bad[] = $this->label($r).' tanpa auth:sanctum';
            }

            // Hanya endpoint verifikasi 2FA yang boleh dipakai token sementara.
            $twoFactor = str_contains($r['uri'], 'auth/two-factor');
            if (! $twoFactor && ! $this->has($r['mw'], 'EnsureApiAccess')) {
                $bad[] = $this->label($r).' tanpa api.access';
            }
        }

        $this->assertSame([], $bad, implode("\n", $bad));
    }

    public function test_endpoint_sensitif_dibatasi_laju_permintaan(): void
    {
        $need = ['api/v1/auth/login', 'api/v1/auth/two-factor', 'api/v1/auth/two-factor/resend', 'forgot-password', 'reset-password'];
        $found = [];

        foreach ($this->routes() as $r) {
            if (in_array($r['uri'], $need, true) && in_array('POST', $r['methods'], true)) {
                $found[$r['uri']] = $this->has($r['mw'], 'ThrottleRequests');
            }
        }

        foreach ($need as $uri) {
            $this->assertArrayHasKey($uri, $found, "Route POST {$uri} tidak ditemukan.");
            $this->assertTrue($found[$uri], "POST {$uri} belum dibatasi laju permintaan.");
        }
    }

    public function test_tidak_ada_route_get_yang_mengubah_data(): void
    {
        $bad = [];

        foreach ($this->routes() as $r) {
            if (! in_array('GET', $r['methods'], true)) {
                continue;
            }

            if (in_array($r['name'], self::GET_EXCEPTIONS, true)) {
                continue;
            }

            $segments = preg_split('#[/\-_.]#', strtolower($r['uri']));

            if (array_intersect($segments, self::MUTATING_WORDS)) {
                $bad[] = $this->label($r);
            }
        }

        $this->assertSame([], $bad, "Route GET bernuansa mengubah data:\n".implode("\n", $bad));
    }

    public function test_route_yang_mengubah_data_tidak_memakai_get(): void
    {
        $bad = [];

        foreach ($this->routes() as $r) {
            if (in_array($r['uri'], self::PUBLIC_URIS, true)) {
                continue;
            }

            $mutating = array_intersect($r['methods'], ['POST', 'PUT', 'PATCH', 'DELETE']);
            $hasCsrfOrToken = $this->has($r['mw'], 'VerifyCsrfToken') || $this->has($r['mw'], 'PreventRequestForgery') || str_starts_with($r['uri'], 'api/');

            if ($mutating && ! $hasCsrfOrToken) {
                $bad[] = $this->label($r);
            }
        }

        $this->assertSame([], $bad, "Route pengubah data tanpa perlindungan CSRF:\n".implode("\n", $bad));
    }
}
