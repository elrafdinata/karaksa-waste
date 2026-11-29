<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Semua tes memakai database KOSONG khusus tes. RefreshDatabase membangun ulang
 * seluruh tabel di database itu, jadi database aplikasi tidak boleh pernah tersentuh.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Dipanggil RefreshDatabase SEBELUM tabel dibangun ulang. */
    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSafeTestDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSafeTestDatabase();
    }

    private function assertSafeTestDatabase(): void
    {
        $name = (string) DB::connection()->getDatabaseName();
        $driver = DB::connection()->getDriverName();

        if ($driver !== 'mysql' || ! str_ends_with($name, '_test')) {
            throw new RuntimeException(
                "TES DIHENTIKAN: database '{$name}' ({$driver}) bukan database tes. "
                .'Nama database tes harus berakhiran _test, misalnya karaksa_waste_test.'
            );
        }
    }
}
