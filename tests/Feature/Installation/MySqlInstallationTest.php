<?php

namespace Tests\Feature\Installation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MySqlInstallationTest extends TestCase
{
    public function test_fresh_migrations_work_with_legacy_timestamp_defaults_and_strict_dates(): void
    {
        if (getenv('KMAIL_MYSQL_INTEGRATION') !== '1') {
            $this->markTestSkipped('Enable the disposable local MySQL installation test explicitly.');
        }
        $connection = config('database.connections.mysql');
        if (! in_array($connection['host'], ['localhost', '127.0.0.1', '::1'], true)) {
            $this->markTestSkipped('This test only uses a local MySQL server.');
        }
        $database = 'kmail_install_test_'.str_replace('-', '', (string) Str::uuid());
        config(['database.connections.installation_admin' => [...$connection, 'url' => null, 'database' => null]]);
        $admin = DB::connection('installation_admin');
        $admin->statement('CREATE DATABASE `'.$database.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        try {
            config(['database.connections.installation_mysql' => [...$connection, 'url' => null, 'database' => $database]]);
            DB::setDefaultConnection('installation_mysql');
            Schema::clearResolvedInstance('db.schema');
            DB::statement('SET SESSION explicit_defaults_for_timestamp = OFF');
            DB::statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");

            $this->artisan('migrate', ['--force' => true, '--no-interaction' => true])->assertSuccessful();

            foreach (['cached_messages' => 'cached_at', 'snoozed_messages' => 'wake_at', 'security_events' => 'expires_at'] as $table => $column) {
                $definition = collect(Schema::getColumns($table))->firstWhere('name', $column);
                $this->assertStringContainsString('current_timestamp', strtolower((string) $definition['default']));
            }
            $event = (string) Str::uuid();
            $expiry = '2027-01-01 12:00:00';
            DB::table('security_events')->insert(['id' => $event, 'event_type' => 'installation_regression', 'expires_at' => $expiry]);
            (require database_path('migrations/2026_12_05_085754_set_explicit_defaults_on_webmail_timestamps.php'))->up();
            $this->assertSame($expiry, DB::table('security_events')->where('id', $event)->value('expires_at'));
            $this->artisan('migrate', ['--force' => true, '--no-interaction' => true])->assertSuccessful();
        } finally {
            DB::purge('installation_mysql');
            $admin->statement('DROP DATABASE `'.$database.'`');
            DB::purge('installation_admin');
        }
    }
}
