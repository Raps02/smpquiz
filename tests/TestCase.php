<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Pengaman: bila konfigurasi di-cache (`php artisan optimize` / `config:cache`), pengaturan
     * tes di phpunit.xml (SQLite memori) DIABAIKAN dan RefreshDatabase akan mengosongkan
     * database asli dari .env. Hentikan tes sebelum itu terjadi.
     */
    protected function setUp(): void
    {
        if (file_exists(__DIR__.'/../bootstrap/cache/config.php')) {
            throw new RuntimeException('Konfigurasi Laravel sedang di-cache. Jalankan "php artisan optimize:clear" dulu, kalau tidak tes akan mengosongkan database asli.');
        }

        parent::setUp();
    }
}
