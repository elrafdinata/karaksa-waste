<?php

namespace App\Modules\IdentityAccess\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bahasa tampilan (Spesifikasi: Indonesia dan Inggris, bawaan Indonesia).
 * Urutan: pilihan tersimpan di akun -> pilihan di sesi (tamu) -> Indonesia.
 */
class SetLocale
{
    public const SUPPORTED = ['id', 'en'];

    public const DEFAULT = 'id';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?: $request->session()->get('locale');

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = self::DEFAULT;
        }

        app()->setLocale($locale);
        // Teks sumber ditulis dalam bahasa Indonesia, jadi cadangannya juga Indonesia.
        app()->setFallbackLocale(self::DEFAULT);

        return $next($request);
    }
}
