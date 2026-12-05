<?php

namespace App\Application\Installation;

use App\Exceptions\InstallationRepairRequired;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

final class RepairEmptyMailboxSchema
{
    private const MIGRATION = '2026_12_03_144021_create_webmail_mailbox_tables';

    private const TABLES = [
        'mail_folders' => ['id', 'account_id', 'remote_path', 'path_hash', 'delimiter', 'role', 'subscribed', 'uidvalidity', 'uidnext', 'highest_modseq', 'message_count', 'unread_count', 'created_at', 'updated_at'],
        'message_references' => ['id', 'account_id', 'folder_id', 'uidvalidity', 'uid', 'message_id', 'provider_id', 'resolution_state', 'created_at', 'updated_at'],
        'cached_messages' => ['id', 'message_reference_id', 'subject', 'sender', 'recipients', 'flags', 'size', 'has_attachments', 'received_at', 'cached_at', 'created_at', 'updated_at'],
        'sync_states' => ['id', 'account_id', 'folder_id', 'strategy', 'cursor', 'version', 'lease_token', 'lease_expires_at', 'last_success_at', 'next_sync_at', 'last_error_code', 'created_at', 'updated_at'],
    ];

    public function handle(): bool
    {
        $repository = app('migration.repository');
        if (! $repository->repositoryExists() || in_array(self::MIGRATION, $repository->getRan(), true)) {
            return false;
        }
        $existing = array_values(array_filter(array_keys(self::TABLES), fn (string $table): bool => Schema::hasTable($table)));
        if ($existing === []) {
            return false;
        }
        foreach ($existing as $table) {
            if (DB::table($table)->exists()) {
                throw new InstallationRepairRequired('The interrupted mailbox migration contains existing data. No tables were reset. An administrator must reconcile the schema and migration history before retrying.');
            }
            $columns = Schema::getColumnListing($table);
            $expected = self::TABLES[$table];
            sort($columns);
            sort($expected);
            if ($columns !== $expected) {
                throw new InstallationRepairRequired('An existing mailbox table has an unexpected schema. No tables were reset. Review the database before retrying installation.');
            }
        }
        foreach (Schema::getTables() as $table) {
            if (in_array($table['name'], $existing, true)) {
                continue;
            }
            foreach (Schema::getForeignKeys($table['name']) as $foreign) {
                if (in_array($foreign['foreign_table'], $existing, true)) {
                    throw new InstallationRepairRequired('Other tables depend on the interrupted mailbox schema. No tables were reset. An administrator must reconcile migration history before retrying.');
                }
            }
        }
        foreach (array_reverse($existing) as $table) {
            Schema::drop($table);
        }
        Log::notice('Removed empty tables from an unrecorded Kmail mailbox migration for retry.', ['migration' => self::MIGRATION, 'tables' => $existing]);

        return true;
    }
}
