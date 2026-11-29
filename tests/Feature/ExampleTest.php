<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_awal_untuk_tamu_mengarah_ke_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}
