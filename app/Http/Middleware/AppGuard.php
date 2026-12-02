<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menahan APK versi lama:
 * APK versi lama (di bawah min_build pada public/unduh/version.json) ditahan di halaman "Perbarui aplikasi".
 * APK mengenalkan diri lewat User-Agent "KarakasaApp/1 KWBuild/<nomor>"; APK sebelum fitur ini tanpa KWBuild dianggap build 0.
 * (Batas sesi tidak aktif ditangani EnforceSessionTimeout di modul IdentityAccess.)
 */
class AppGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($blocked = $this->blockOutdatedApp($request)) {
            return $blocked;
        }

        return $next($request);
    }

    private function blockOutdatedApp(Request $request): ?Response
    {
        $ua = (string) $request->userAgent();
        if (! str_contains($ua, 'KarakasaApp/1')) {
            return null;
        }
        $build = preg_match('/KWBuild\/(\d+)/', $ua, $m) ? (int) $m[1] : 0;
        if ($build >= $this->minBuild()) {
            return null;
        }

        $url = url('/unduh/karaksa-waste.apk');
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Aplikasi perlu diperbarui.',
                'code' => 'app_update_required',
                'errors' => ['url' => $url],
            ], 426);
        }

        return response()->view('errors.app-update', ['apkUrl' => $url], 426);
    }

    private function minBuild(): int
    {
        $override = config('app_guard.min_build');
        if ($override !== null) {
            return (int) $override;
        }
        $file = public_path('unduh/version.json');
        if (! is_file($file)) {
            return 0;
        }
        $data = json_decode((string) @file_get_contents($file), true);

        return is_array($data) ? max(0, (int) ($data['min_build'] ?? 0)) : 0;
    }
}
