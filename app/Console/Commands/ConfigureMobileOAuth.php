<?php

namespace App\Console\Commands;

use App\Application\Mobile\MobileInstallation;
use Database\Seeders\MobileClientSeeder;
use Illuminate\Console\Command;
use Laravel\Passport\Passport;

class ConfigureMobileOAuth extends Command
{
    protected $signature = 'mobile:configure';

    protected $description = 'Provision the official public mobile clients and missing OAuth signing keys';

    public function handle(MobileInstallation $installation): int
    {
        $installation->issuer();
        foreach (config('mobile.clients') as $platform => $definition) {
            $installation->callback($platform);
        }
        if (! is_file(Passport::keyPath('oauth-private.key')) && ! is_file(Passport::keyPath('oauth-public.key'))) {
            $this->call('passport:keys', ['--no-interaction' => true]);
        }
        if (! is_file(Passport::keyPath('oauth-private.key')) || ! is_file(Passport::keyPath('oauth-public.key'))) {
            $this->error('OAuth key pair is incomplete. Restore the matching keys before continuing.');

            return self::FAILURE;
        }
        $this->call('db:seed', ['--class' => MobileClientSeeder::class, '--force' => true, '--no-interaction' => true]);
        $this->info('Official mobile OAuth clients are provisioned. No administrator approval is required for users.');

        return self::SUCCESS;
    }
}
