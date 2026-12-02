<?php

namespace App\Http\Controllers;

use App\Support\PublicSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Halaman depan publik. Hanya menampilkan angka agregat (tanpa data pribadi). */
class LandingController extends Controller
{
    public function __invoke(Request $request): View|Response|RedirectResponse
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        // Di dalam aplikasi, halaman depan web tidak boleh tampil: kembalikan aplikasi ke layar masuk native.
        if (str_contains((string) $request->userAgent(), 'KarakasaApp')) {
            return response()->view('errors.session-ended');
        }

        $data = PublicSummary::get();

        return view('landing', [
            'stats' => $data['stats'],
            'sales' => $data['sales'],
            'apk' => $this->apk(),
        ]);
    }

    /** Data langsung untuk pembaruan otomatis halaman depan (tanpa data pribadi). */
    public function summary(): JsonResponse
    {
        return response()->json(PublicSummary::get())->header('Cache-Control', 'public, max-age=30');
    }

    /** @return array{ada: bool, version: string, build: int, mb: string} */
    private function apk(): array
    {
        $file = public_path('unduh/karaksa-waste.apk');
        $info = ['ada' => is_file($file), 'version' => '', 'build' => 0, 'mb' => ''];
        if ($info['ada']) {
            $info['mb'] = number_format(filesize($file) / 1048576, 1, ',', '.');
        }
        $json = public_path('unduh/version.json');
        if (is_file($json)) {
            $data = json_decode((string) @file_get_contents($json), true);
            if (is_array($data)) {
                $info['version'] = (string) ($data['version'] ?? '');
                $info['build'] = (int) ($data['build'] ?? 0);
            }
        }

        return $info;
    }
}
