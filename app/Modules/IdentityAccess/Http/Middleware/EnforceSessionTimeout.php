<?php

namespace App\Modules\IdentityAccess\Http\Middleware;

use App\Modules\SystemAdministration\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengakhiri sesi yang tidak aktif melebihi batas role (15/30 menit, Spesifikasi 3.6).
 * Setiap request yang sampai ke server dihitung sebagai aktivitas.
 */
class EnforceSessionTimeout
{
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

        $request->session()->put('last_activity_at', time());

        return $next($request);
    }
}
