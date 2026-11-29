<?php

namespace App\Modules\IdentityAccess\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa jawaban API: header Accept-Language (id atau en), lalu preferensi akun, lalu bawaan aplikasi.
 */
class ApiLocale
{
    private const SUPPORTED = ['id', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $wanted = strtolower(substr((string) $request->header('Accept-Language', ''), 0, 2));

        if (! in_array($wanted, self::SUPPORTED, true)) {
            $wanted = strtolower((string) $request->user()?->locale);
        }

        if (in_array($wanted, self::SUPPORTED, true)) {
            app()->setLocale($wanted);
        }

        return $next($request);
    }
}
