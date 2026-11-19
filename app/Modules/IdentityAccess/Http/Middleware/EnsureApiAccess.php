<?php

namespace App\Modules\IdentityAccess\Http\Middleware;

use App\Http\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dipasang setelah auth:sanctum pada endpoint API yang dilindungi.
 * - akun nonaktif: token dicabut (Spesifikasi 3.4)
 * - token sementara 2FA belum boleh memakai API biasa (Spesifikasi 3.5)
 * - password sementara wajib diganti dulu (Spesifikasi 3.5)
 */
class EnsureApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            $user?->currentAccessToken()?->delete();

            return ApiResponse::error('Akun tidak aktif atau token tidak valid.', 401, 'unauthenticated');
        }

        if (! $user->tokenCan('*')) {
            return ApiResponse::error('Verifikasi dua langkah belum selesai.', 403, 'two_factor_required');
        }

        if ($user->must_change_password && ! $request->routeIs('api.v1.auth.password')) {
            return ApiResponse::error('Password sementara wajib diganti terlebih dahulu.', 403, 'password_change_required');
        }

        return $next($request);
    }
}
