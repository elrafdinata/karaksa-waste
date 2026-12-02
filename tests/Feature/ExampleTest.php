<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_awal_untuk_tamu_menampilkan_halaman_depan(): void
    {
        $this->get('/')->assertOk()->assertSee('KARAKSA WASTE');
    }
}
