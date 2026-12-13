<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ManagePushRelayInstallation extends Command
{
    protected $signature = 'mobile:relay-installation {installation : UUID from the installation discovery document} {--revoke : Revoke this installation and remove its device registrations}';

    protected $description = 'Enroll, rotate credentials for, or revoke a Kmail installation on the shared push relay';

    public function handle(): int
    {
        $id = $this->argument('installation');
        if (! Str::isUuid($id)) {
            $this->error('Use the installation UUID from /.well-known/kmail-configuration.');

            return self::FAILURE;
        }
        if ($this->option('revoke')) {
            DB::transaction(function () use ($id): void {
                DB::table('push_relay_installations')->where('id', $id)->lockForUpdate()->first();
                DB::table('push_relay_installations')->where('id', $id)->update(['revoked_at' => now(), 'updated_at' => now()]);
                DB::table('push_relay_registrations')->where('installation_id', $id)->delete();
            });
            $this->info('Installation revoked and device registrations removed.');

            return self::SUCCESS;
        }
        $token = Str::random(64);
        DB::transaction(function () use ($id, $token): void {
            $existing = DB::table('push_relay_installations')->where('id', $id)->lockForUpdate()->first();
            DB::table('push_relay_installations')->updateOrInsert(['id' => $id], ['token_hash' => hash('sha256', $token), 'revoked_at' => null, 'updated_at' => now(), 'created_at' => $existing?->created_at ?? now()]);
        });
        $this->info('Installation enrolled. Previous relay credentials for this installation are invalid.');
        $this->line('KMAIL_PUSH_RELAY_TOKEN='.$token);
        $this->line('Keep this credential on that installation server; never add it to the mobile app.');

        return self::SUCCESS;
    }
}
