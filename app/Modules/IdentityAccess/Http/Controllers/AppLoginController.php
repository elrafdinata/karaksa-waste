<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Support\ApiResponse;
use App\Models\User;
use App\Modules\IdentityAccess\Http\Middleware\EnforceSessionTimeout;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Masuk otomatis ke versi web dari aplikasi Android (tanpa login kedua).
 *
 * Alur: aplikasi yang sudah login penuh (token Sanctum, 2FA sudah lewat) meminta tiket sekali pakai
 * (berlaku 60 detik), lalu WebView membukanya. Tiket ditukar menjadi sesi web biasa, sehingga semua
 * izin, batas waktu sesi, dan pemeriksaan role tetap sama persis dengan web.
 */
class AppLoginController extends Controller
{
    private const TICKET = 'app-web-ticket:';

    private const USED = 'app-web-ticket-used:';

    private const TTL_SECONDS = 60;

    public function __construct(private AuditLogger $audit)
    {
    }

    /** API (token penuh): terbitkan tiket sekali pakai. */
    public function issue(Request $request): JsonResponse
    {
        $user = $request->user();

        // Token aplikasi berumur panjang tidak boleh menghidupkan sesi web yang sudah berakhir karena tidak aktif.
        if (! $this->recentlyActive($request, $user)) {
            $token = $user->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }
            $this->audit->record('auth.session_timeout', 'identity_access', [
                'actor' => $user,
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'after' => ['channel' => 'app_ticket'],
            ]);

            return ApiResponse::error('Sesi berakhir karena tidak ada aktivitas. Silakan masuk lagi.', 401, 'idle_timeout');
        }

        $ticket = Str::random(64);

        Cache::put(self::TICKET.hash('sha256', $ticket), $user->id, now()->addSeconds(self::TTL_SECONDS));

        $this->audit->record('auth.web_ticket_issued', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'after' => ['channel' => 'api'],
        ]);

        return ApiResponse::ok([
            'url' => '/app-login?'.http_build_query([
                'ticket' => $ticket,
                'next' => $this->safePath($request->input('path')),
            ]),
            'expires_in' => self::TTL_SECONDS,
        ]);
    }

    /** Web: tukar tiket menjadi sesi web, lalu arahkan ke halaman tujuan. */
    public function consume(Request $request): RedirectResponse
    {
        $ticket = (string) $request->query('ticket', '');

        if (! preg_match('/^[A-Za-z0-9]{64}$/', $ticket)) {
            return redirect()->route('login');
        }

        $hash = hash('sha256', $ticket);

        // Hanya satu permintaan yang boleh memakai tiket yang sama (add() gagal bila sudah ada).
        if (! Cache::add(self::USED.$hash, 1, now()->addMinutes(2))) {
            return redirect()->route('login');
        }

        $userId = Cache::pull(self::TICKET.$hash);
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->isActive()) {
            return redirect()->route('login');
        }

        Auth::login($user);
        $request->session()->regenerate();
        // Tiket hanya terbit dari token penuh, yaitu setelah 2FA (bila wajib) sudah lulus di aplikasi.
        $request->session()->put('two_factor_verified', true);
        $request->session()->put('last_activity_at', time());
        Cache::put(EnforceSessionTimeout::ACTIVE_KEY.$user->id, time(), now()->addDays(2));

        $user->forceFill(['last_login_at' => now()])->save();

        $this->audit->record('auth.login', 'identity_access', [
            'actor' => $user,
            'entity_type' => 'user',
            'entity_id' => $user->id,
            'after' => ['channel' => 'app_webview'],
        ]);

        $next = $this->safePath($request->query('next'));

        // Sambutan hanya untuk masuk ke dashboard, dan paling sering sekali per 30 menit,
        // supaya pemulihan sesi di tengah pekerjaan tidak diganggu.
        if ($next === '/dashboard' && Cache::add('welcome-shown:'.$user->id, 1, now()->addMinutes(30))) {
            return WelcomeController::after($request, $next);
        }

        return redirect($next);
    }

    /**
     * Boleh masuk-otomatis bila pengguna aktif dalam batas waktu sesi rolenya, atau token baru saja
     * dibuat (login + 2FA barusan, kurang dari 2 menit).
     */
    private function recentlyActive(Request $request, User $user): bool
    {
        $last = (int) Cache::get(EnforceSessionTimeout::ACTIVE_KEY.$user->id, 0);
        if ($last > 0 && (time() - $last) <= $user->sessionTimeoutMinutes() * 60) {
            return true;
        }

        $token = $user->currentAccessToken();
        $created = $token instanceof PersonalAccessToken ? $token->created_at : null;

        return $created !== null && $created->gt(now()->subMinutes(2));
    }

    /** Hanya jalur lokal sederhana yang diterima; selain itu ke dashboard. */
    private function safePath(mixed $path): string
    {
        if (
            is_string($path)
            && strlen($path) <= 200
            && preg_match('#^/[A-Za-z0-9/_.\-?=&%]*$#', $path)
            && ! str_starts_with($path, '//')
        ) {
            return $path;
        }

        return '/dashboard';
    }
}
