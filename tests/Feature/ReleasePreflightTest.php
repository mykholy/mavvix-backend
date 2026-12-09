<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class ReleasePreflightTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_configuration_fails_before_database_inspection_without_secret_output(): void
    {
        $digest = str_repeat('a', 64);
        config(['app.debug' => true, 'mavvix.ingest_token_sha256' => $digest, 'mavvix.management_token_sha256' => $digest]);
        $this->artisan('mavvix:release-preflight')
            ->expectsOutput('FAIL: debug disabled')
            ->expectsOutput('FAIL: separate token digests')
            ->expectsOutput('Release configuration not ready. No database query executed.')
            ->doesntExpectOutput($digest)
            ->assertExitCode(1);
    }

    public function test_valid_production_settings_require_real_mysql_schema(): void
    {
        $driver = config('database.default');
        $this->app->instance('env', 'production');
        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.url' => 'https://dash.mavvix.com',
            'session.secure' => true,
            'session.driver' => 'file',
            'mavvix.ingest_token_sha256' => str_repeat('a', 64),
            'mavvix.management_token_sha256' => str_repeat('b', 64),
        ]);
        try {
            $code = Artisan::call('mavvix:release-preflight');
            $output = Artisan::output();
            $this->assertStringContainsString('PASS: separate token digests', $output);
            if ($driver === 'mysql') {
                $this->assertSame(0, $code, $output);
                $this->assertStringContainsString('PASS: MySQL connectivity and required schema columns.', $output);
            } else {
                $this->assertSame(1, $code, $output);
                $this->assertStringContainsString('FAIL: MySQL configured', $output);
            }
        } finally {
            $this->app->instance('env', 'testing');
            config(['app.env' => 'testing']);
        }
    }
}
