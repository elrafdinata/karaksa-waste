<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class NotifyAndVersionTest extends TestCase
{
    public function test_ringkasan_lonceng_mewajibkan_login(): void
    {
        $this->get('/notifikasi/ringkasan')->assertRedirect(route('login'));
    }

    public function test_versi_apk_publik_dan_berbentuk_benar(): void
    {
        $res = $this->getJson('/api/v1/app/version')->assertOk();
        $res->assertJsonStructure(['success', 'data' => ['version', 'build', 'min_build', 'url', 'notes']]);

        $data = $res->json('data');
        $this->assertIsInt($data['build']);
        $this->assertLessThanOrEqual($data['build'], $data['min_build']);
    }
}
