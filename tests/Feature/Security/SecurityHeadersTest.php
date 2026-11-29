<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_halaman_web_dan_api_mengirim_header_keamanan(): void
    {
        foreach (['/login', '/api/v1/ping'] as $uri) {
            $res = $this->get($uri, ['Accept' => 'text/html']);

            $res->assertHeader('X-Content-Type-Options', 'nosniff');
            $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
            $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $res->assertHeader('Permissions-Policy');
        }
    }

    public function test_hsts_hanya_dikirim_lewat_https(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_error_404_juga_membawa_header_keamanan(): void
    {
        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
