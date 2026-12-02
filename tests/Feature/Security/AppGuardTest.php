<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class AppGuardTest extends TestCase
{
    private const OLD = 'Mozilla/5.0 (Linux; Android 14) KarakasaApp/1';

    public function test_apk_lama_tanpa_build_ditahan_di_halaman_perbarui(): void
    {
        config(['app_guard.min_build' => 1]);

        $res = $this->withHeaders(['User-Agent' => self::OLD])->get('/login');
        $res->assertStatus(426);
        $res->assertSee('/unduh/karaksa-waste.apk', false);
    }

    public function test_apk_baru_dan_browser_biasa_tidak_ditahan(): void
    {
        config(['app_guard.min_build' => 1]);

        $this->withHeaders(['User-Agent' => self::OLD.' KWBuild/3'])->get('/login')->assertOk();
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120'])->get('/')->assertOk();
    }

    public function test_apk_di_bawah_min_build_ditahan_dan_json_dibalas_426(): void
    {
        config(['app_guard.min_build' => 5]);

        $this->withHeaders(['User-Agent' => self::OLD.' KWBuild/4'])
            ->getJson('/login')->assertStatus(426)->assertJsonPath('code', 'app_update_required');
    }
}
