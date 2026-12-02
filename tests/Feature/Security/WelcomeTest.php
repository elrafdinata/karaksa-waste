<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class WelcomeTest extends TestCase
{
    public function test_tamu_tidak_bisa_membuka_halaman_sambutan(): void
    {
        $this->get('/selamat-datang')->assertRedirect(route('login'));
    }
}
