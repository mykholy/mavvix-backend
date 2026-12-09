<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseReleaseDriverTest extends TestCase
{
    public function test_configured_database_driver_matches_release_fixture(): void
    {
        $expected = getenv('MAVVIX_EXPECTED_TEST_DRIVER') ?: 'sqlite';

        $this->assertContains($expected, ['sqlite', 'mysql']);
        $this->assertSame($expected, DB::connection()->getDriverName());
        $this->assertSame($expected, DB::connection()->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME));

        if ($expected === 'mysql') {
            $this->assertSame('mavvix_fixture', DB::connection()->getDatabaseName());
            $this->assertSame('127.0.0.1', config('database.connections.mysql.host'));
            $this->assertStringStartsWith('8.4.', (string) DB::selectOne('SELECT VERSION() AS version')->version);
        }
    }
}
