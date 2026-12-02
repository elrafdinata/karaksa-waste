<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Masuk otomatis dari aplikasi Android (/app-login): hanya tiket sah yang menjadi sesi web.
 */
class AppLoginTest extends TestCase
{
    public function test_tiket_berbentuk_salah_ditolak_dan_tidak_membuat_sesi(): void
    {
        foreach (['', 'abc', str_repeat('!', 64), str_repeat('a', 63), str_repeat('a', 65)] as $ticket) {
            $this->get('/app-login?ticket='.urlencode($ticket))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_tiket_yang_tidak_pernah_diterbitkan_ditolak(): void
    {
        $this->get('/app-login?ticket='.str_repeat('a', 64))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tiket_milik_pengguna_yang_tidak_ada_ditolak(): void
    {
        $ticket = str_repeat('b', 64);
        Cache::put('app-web-ticket:'.hash('sha256', $ticket), 999999999, now()->addSeconds(60));

        $this->get('/app-login?ticket='.$ticket.'&next=/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_tiket_yang_sudah_dipakai_tidak_bisa_dipakai_lagi(): void
    {
        $ticket = str_repeat('c', 64);
        $hash = hash('sha256', $ticket);

        // Tanda "sudah dipakai" menolak tiket walau datanya masih ada.
        Cache::put('app-web-ticket-used:'.$hash, 1, now()->addMinutes(2));
        Cache::put('app-web-ticket:'.$hash, 999999999, now()->addSeconds(60));

        $this->get('/app-login?ticket='.$ticket)->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_penerbitan_tiket_membutuhkan_token(): void
    {
        $this->postJson('/api/v1/auth/web-ticket')->assertStatus(401);
    }
}
