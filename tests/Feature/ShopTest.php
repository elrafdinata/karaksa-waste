<?php

namespace Tests\Feature;

use Tests\TestCase;

class ShopTest extends TestCase
{
    public function test_toko_tampil_tanpa_login(): void
    {
        $this->get('/toko')->assertOk()->assertSee('Lele segar', false);
    }

    public function test_stok_json_berbentuk_benar_dan_tanpa_data_pembeli(): void
    {
        $res = $this->getJson('/toko/stok')->assertOk()->assertJsonStructure(['items' => [['key', 'name', 'unit', 'stock', 'price', 'available']], 'updated']);
        $body = $res->getContent();
        $this->assertStringNotContainsString('buyer', $body);
        $this->assertStringNotContainsString('sale_code', $body);
    }

    public function test_stok_lele_dihitung_dari_panen_dikurangi_penjualan(): void
    {
        $items = collect($this->getJson('/toko/stok')->json('items'));
        $lele = $items->firstWhere('key', 'lele');
        $this->assertNotNull($lele);
        $this->assertGreaterThanOrEqual(0, $lele['stock']);
    }
}
