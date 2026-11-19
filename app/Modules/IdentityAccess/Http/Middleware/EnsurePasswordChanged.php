<?php

namespace App\Modules\IdentityAccess\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengguna dengan password sementara (must_change_password) wajib menggantinya
 * dulu sebelum memakai bagian lain aplikasi (Spesifikasi 3.5).
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user
            && $user->must_change_password
            && ! $request->routeIs('password.change', 'password.update', 'logout', 'locale.update')
        ) {
            if ($request->expectsJson()) {
                abort(403, 'Password sementara wajib diganti terlebih dahulu.');
            }

            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
