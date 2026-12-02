<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    private const APK = 'Mozilla/5.0 (Linux; Android 14) KarakasaApp/1 KWBuild/5';

    public function test_halaman_depan_tidak_punya_form_login_dan_menampilkan_angka(): void
    {
        $res = $this->get('/')->assertOk();

        $res->assertSee('Dari', false)->assertSee('nasabah aktif', false);
        $res->assertDontSee('name="password"', false);
        $res->assertDontSee('name="login"', false);
    }

    public function test_login_web_ditutup_di_browser(): void
    {
        $this->get('/login')->assertRedirect('/');
        $this->post('/login', ['login' => 'x', 'password' => 'y'])->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_di_dalam_aplikasi_halaman_login_meminta_aplikasi_keluar(): void
    {
        $this->withHeaders(['User-Agent' => self::APK])->get('/login')
            ->assertOk()->assertSee("postMessage('logout')", false);
    }

    public function test_halaman_lupa_password_tetap_ada(): void
    {
        $this->get('/forgot-password')->assertOk();
    }

    public function test_ringkasan_publik_berbentuk_benar_dan_tanpa_data_pembeli(): void
    {
        $res = $this->getJson('/ringkasan-publik')->assertOk();

        $res->assertJsonStructure([
            'stats' => ['sampah', 'nasabah', 'maggot', 'lele'],
            'sales' => [
                'lele' => ['qty', 'trx', 'amount', 'avg', 'months'],
                'maggot' => ['qty', 'trx', 'amount', 'avg', 'months', 'products'],
                'recent',
            ],
            'updated',
        ]);
        $this->assertCount(6, $res->json('sales.lele.months'));

        $body = strtolower($res->getContent());
        foreach (['buyer', 'sale_code', 'payment_reference', 'operator'] as $secret) {
            $this->assertStringNotContainsString($secret, $body);
        }
    }

    public function test_halaman_depan_di_dalam_aplikasi_meminta_keluar_bukan_menampilkan_website(): void
    {
        $this->withHeaders(['User-Agent' => self::APK])->get('/')
            ->assertOk()->assertSee("postMessage('logout')", false)->assertDontSee('Dari', false);
    }
}
