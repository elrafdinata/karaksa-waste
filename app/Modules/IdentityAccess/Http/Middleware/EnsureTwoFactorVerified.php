<?php

namespace App\Modules\IdentityAccess\Http\Middleware;

use App\Modules\IdentityAccess\Services\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengguna yang wajib 2FA belum boleh memakai aplikasi sebelum kode OTP
 * diverifikasi pada sesi ini.
 */
class EnsureTwoFactorVerified
{
    public function __construct(private TwoFactorService $twoFactor)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user
            && ! $request->session()->get('two_factor_verified', false)
            && ! $request->routeIs('two-factor.*', 'logout', 'locale.update')
            && $this->twoFactor->isRequiredFor($user)
        ) {
            if ($request->expectsJson()) {
                abort(403, 'Verifikasi dua langkah diperlukan.');
            }

            return redirect()->route('two-factor.show');
        }

        return $next($request);
    }
}
