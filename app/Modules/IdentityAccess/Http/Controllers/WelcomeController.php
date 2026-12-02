<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman sambutan sesudah login berhasil (ilustrasi + kalimat menjaga lingkungan),
 * lalu otomatis masuk ke halaman tujuan. Tujuan disimpan di sesi oleh server, bukan dari parameter alamat.
 */
class WelcomeController extends Controller
{
    private const SESSION_KEY = 'welcome_next';

    /** Halaman yang tidak boleh menjadi tujuan setelah masuk. */
    private const BLOCKED_PREFIXES = ['/login', '/logout', '/two-factor', '/selamat-datang', '/app-login'];

    /** Dipanggil setelah login (dan 2FA) selesai: simpan tujuan, lalu arahkan ke halaman sambutan. */
    public static function after(Request $request, ?string $target = null): RedirectResponse
    {
        $target ??= $request->session()->pull('url.intended');
        $request->session()->put(self::SESSION_KEY, self::safeNext($target, $request->getHost()));

        return redirect()->route('welcome');
    }

    /**
     * Hanya jalur lokal yang diterima (host sama atau tanpa host); selain itu ke dashboard.
     * Pure function agar mudah diuji.
     */
    public static function safeNext(?string $url, string $host): string
    {
        $fallback = '/dashboard';
        if (! is_string($url) || $url === '' || strlen($url) > 300) {
            return $fallback;
        }

        $parts = parse_url($url);
        if ($parts === false) {
            return $fallback;
        }
        if (isset($parts['host']) && strcasecmp($parts['host'], $host) !== 0) {
            return $fallback;
        }

        $path = $parts['path'] ?? '/';
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return $fallback;
        }
        foreach (self::BLOCKED_PREFIXES as $blocked) {
            if ($path === $blocked || str_starts_with($path, $blocked.'/')) {
                return $fallback;
            }
        }
        if (! preg_match('#^/[A-Za-z0-9/_.\-%]*$#', $path)) {
            return $fallback;
        }

        $query = isset($parts['query']) && preg_match('/^[A-Za-z0-9_.\-=&%\[\]+]*$/', $parts['query'])
            ? '?'.$parts['query']
            : '';

        return $path.$query;
    }

    public function show(Request $request): View|RedirectResponse
    {
        // Sekali tampil: muat ulang halaman ini langsung membawa ke dashboard.
        $next = $request->session()->pull(self::SESSION_KEY);
        if (! is_string($next) || $next === '' || $next[0] !== '/') {
            return redirect()->route('dashboard');
        }

        return view('auth.welcome', ['next' => $next]);
    }
}
