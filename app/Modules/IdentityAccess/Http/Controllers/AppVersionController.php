<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Versi APK terbaru yang tersedia di server. Sumbernya berkas public/unduh/version.json
 * (diunggah bersama APK), sehingga rilis baru tidak perlu mengubah kode server.
 * Publik dan hanya-baca: isinya bukan rahasia (sama dengan tombol unduh di halaman login).
 */
class AppVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $file = public_path('unduh/version.json');
        $raw = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $raw = is_array($raw) ? $raw : [];

        $build = max(0, (int) ($raw['build'] ?? 0));
        $min = min($build, max(0, (int) ($raw['min_build'] ?? 0)));
        $apk = file_exists(public_path('unduh/karaksa-waste.apk'));

        return ApiResponse::ok([
            'version' => mb_substr((string) ($raw['version'] ?? ''), 0, 20),
            'build' => $apk ? $build : 0,
            'min_build' => $apk ? $min : 0,
            'url' => $apk ? asset('unduh/karaksa-waste.apk') : null,
            'notes' => mb_substr((string) ($raw['notes'] ?? ''), 0, 300),
        ]);
    }
}
