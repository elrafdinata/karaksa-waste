<?php

namespace App\Modules\IdentityAccess\Http\Middleware;

use App\Modules\SystemAdministration\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengakhiri sesi yang tidak aktif melebihi batas role (15/30 menit, Spesifikasi 3.6).
 * Request yang dilakukan pengguna dihitung sebagai aktivitas; pengecekan lonceng otomatis
 * (/notifikasi/ringkasan, tiap 20 detik) tidak, supaya halaman yang dibiarkan terbuka tetap berakhir.
 */
class EnforceSessionTimeout
{
    /** Waktu aktivitas terakhir pengguna (dibaca AppLoginController untuk memutuskan masuk-otomatis APK). */
    public const ACTIVE_KEY = 'kw-user-active:';

    public function __construct(private AuditLogger $audit)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $limitSeconds = $user->sessionTimeoutMinutes() * 60;
        $last = $request->session()->get('last_activity_at');

        if ($last !== null && (time() - (int) $last) > $limitSeconds) {
            $this->audit->record('auth.session_timeout', 'identity_access', [
                'actor' => $user,
                'entity_type' => 'user',
                'entity_id' => $user->id,
            ]);

            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(401, 'Sesi berakhir karena tidak ada aktivitas.');
            }

            return redirect()->route('login')
                ->withErrors(['login' => 'Sesi berakhir karena tidak ada aktivitas. Silakan login kembali.']);
        }

        if ($last === null || ! $request->is('notifikasi/ringkasan')) {
            $request->session()->put('last_activity_at', time());
            Cache::put(self::ACTIVE_KEY.$user->id, time(), now()->addDays(2));
        }

        return $next($request);
    }
}
