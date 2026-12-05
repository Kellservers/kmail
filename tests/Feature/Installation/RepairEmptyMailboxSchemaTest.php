<?php

namespace Tests\Feature\Installation;

use App\Application\Installation\RepairEmptyMailboxSchema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class RepairEmptyMailboxSchemaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'installation_repair', 'database.connections.installation_repair' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        app('migration.repository')->createRepository();
        Schema::create('mail_accounts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
        });
        (require database_path('migrations/2026_12_03_144021_create_webmail_mailbox_tables.php'))->up();
        Schema::drop('sync_states');
        Schema::drop('cached_messages');
        Schema::drop('message_references');
    }

    public function test_only_empty_unrecorded_mailbox_tables_are_rebuilt_and_existing_account_data_is_preserved(): void
    {
        $id = (string) Str::uuid();
        DB::table('mail_accounts')->insert(['id' => $id]);

        $this->assertTrue(app(RepairEmptyMailboxSchema::class)->handle());
        (require database_path('migrations/2026_12_03_144021_create_webmail_mailbox_tables.php'))->up();

        $this->assertSame($id, DB::table('mail_accounts')->value('id'));
        foreach (['mail_folders', 'message_references', 'cached_messages', 'sync_states'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
        }
    }

    public function test_populated_mailbox_tables_are_never_reset(): void
    {
        $account = (string) Str::uuid();
        $folder = (string) Str::uuid();
        DB::table('mail_accounts')->insert(['id' => $account]);
        DB::table('mail_folders')->insert(['id' => $folder, 'account_id' => $account, 'remote_path' => 'INBOX', 'path_hash' => hash('sha256', 'INBOX')]);

        try {
            app(RepairEmptyMailboxSchema::class)->handle();
            $this->fail('Populated tables must be preserved.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('No tables were reset', $exception->getMessage());
        }

        $this->assertSame($folder, DB::table('mail_folders')->value('id'));
    }

    public function test_completed_migration_is_never_repaired(): void
    {
        app('migration.repository')->log('2026_12_03_144021_create_webmail_mailbox_tables', 1);

        $this->assertFalse(app(RepairEmptyMailboxSchema::class)->handle());

        $this->assertTrue(Schema::hasTable('mail_folders'));
    }

    public function test_external_foreign_keys_block_repair_even_if_the_tables_are_empty(): void
    {
        Schema::create('other_records', function (Blueprint $table): void {
            $table->foreignUuid('folder_id')->references('id')->on('mail_folders');
        });

        try {
            app(RepairEmptyMailboxSchema::class)->handle();
            $this->fail('External dependencies must block schema repair.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('No tables were reset', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasTable('mail_folders'));
        $this->assertTrue(Schema::hasTable('other_records'));
    }

    public function test_unexpected_schema_is_left_intact(): void
    {
        Schema::table('mail_folders', function (Blueprint $table): void {
            $table->string('custom_column')->nullable();
        });

        try {
            app(RepairEmptyMailboxSchema::class)->handle();
            $this->fail('Unexpected schemas must not be replaced.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('unexpected schema', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasColumn('mail_folders', 'custom_column'));
    }

    public function test_later_populated_table_prevents_any_earlier_table_from_being_dropped(): void
    {
        Schema::create('message_references', function (Blueprint $table): void {
            $table->uuid('id')->primary();
        });
        $id = (string) Str::uuid();
        DB::table('message_references')->insert(['id' => $id]);

        try {
            app(RepairEmptyMailboxSchema::class)->handle();
            $this->fail('All tables must be checked before any schema is changed.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('existing data', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasTable('mail_folders'));
        $this->assertSame($id, DB::table('message_references')->value('id'));
    }
}
