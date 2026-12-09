<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ReleasePreflight extends Command
{
    protected $signature = 'mavvix:release-preflight';
    protected $description = 'Read-only production configuration and schema readiness gate';

    public function handle(): int
    {
        $key = (string) config('app.key');
        $decoded = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
        $ingest = (string) config('mavvix.ingest_token_sha256');
        $manage = (string) config('mavvix.management_token_sha256');

        $checks = [
            'production environment' => app()->environment('production') && config('app.env') === 'production',
            'debug disabled' => config('app.debug') === false,
            'canonical HTTPS URL' => rtrim((string) config('app.url'), '/') === 'https://dash.mavvix.com',
            'valid application key' => is_string($decoded) && Encrypter::supported($decoded, (string) config('app.cipher')),
            'secure session cookie' => config('session.secure') === true,
            'persistent session driver' => in_array(config('session.driver'), ['file', 'database', 'redis'], true),
            'separate token digests' => preg_match('/^[a-f0-9]{64}$/D', $ingest) === 1 && preg_match('/^[a-f0-9]{64}$/D', $manage) === 1 && !hash_equals($ingest, $manage),
            'MySQL configured' => config('database.default') === 'mysql',
        ];
        $failed = false;
        foreach ($checks as $name => $pass) {
            $this->line(($pass ? 'PASS: ' : 'FAIL: ').$name);
            $failed = $failed || !$pass;
        }
        if ($failed) {
            $this->error('Release configuration not ready. No database query executed.');
            return self::FAILURE;
        }

        try {
            $connection = DB::connection();
            if ($connection->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) !== 'mysql') {
                $this->error('FAIL: Actual PDO driver is not MySQL.');
                return self::FAILURE;
            }
            $schema = $connection->getSchemaBuilder();
            $required = [
                'mavvix_leads' => ['id','request_key','payload_hash','lead_type','data','actor_hash','status'],
                'lead_activities' => ['lead_id','action','from_status','to_status'],
                'lead_rate_limits' => ['key','attempts','expires_at'],
                'users' => ['id','email','is_admin','is_active','app_authentication_secret'],
            ];
            if (config('session.driver') === 'database') {
                $required['sessions'] = ['id','payload','last_activity'];
            }
            foreach ($required as $table => $columns) {
                if (!$schema->hasColumns($table, $columns)) {
                    $this->error('FAIL: Required schema: '.$table);
                    return self::FAILURE;
                }
            }
        } catch (Throwable) {
            $this->error('FAIL: Database connectivity or schema inspection. Details withheld.');
            return self::FAILURE;
        }
        $this->info('PASS: MySQL connectivity and required schema columns.');
        $this->warn('Read-only preflight only: TLS, document root, migrations, backups, live intake, notifications and reconciliation require separate acceptance.');
        return self::SUCCESS;
    }
}
