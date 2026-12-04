<?php

namespace App\Console\Commands;

use App\Application\Installation\FinalizeInstallation;
use App\Contracts\Providers\ProfileRegistry;
use Illuminate\Console\Command;
use Throwable;

class InstallWebmail extends Command
{
    protected $signature = 'webmail:install {--force : Apply installation without an interactive confirmation} {--template : Print a non-secret deployment configuration template without installing}';

    protected $description = 'Install Kmail using deployment-owned database and approved mail server configuration';

    public function handle(FinalizeInstallation $finalize, ProfileRegistry $registry): int
    {
        if ($this->option('template')) {
            $this->line(json_encode(['version' => 1, 'name' => config('app.name'), 'theme' => config('webmail.default_theme'), 'max_attachment_bytes' => config('webmail.max_attachment_bytes'), 'default_profile' => config('mailservers.default'), 'profiles' => array_map(function (array $profile): array {
                return ['domains' => $profile['domains'] ?? [], 'auth_modes' => $profile['auth_modes'] ?? ['password'],
                    'imap' => array_intersect_key($profile['imap'] ?? [], array_flip(['host', 'port', 'encryption'])),
                    'smtp' => array_intersect_key($profile['smtp'] ?? [], array_flip(['host', 'port', 'encryption'])),
                    'sieve' => isset($profile['sieve']) ? array_intersect_key($profile['sieve'], array_flip(['host', 'port', 'encryption'])) : null];
            }, config('mailservers.profiles'))], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $this->comment('Store reviewed configuration outside public storage and set WEBMAIL_DEPLOYMENT_PATH to its private location. Never add credentials to this template.');

            return self::SUCCESS;
        }
        if (! $this->option('force') && ! $this->confirm('Run migrations and lock this Kmail installation?')) {
            return self::FAILURE;
        }
        try {
            $registry->get(config('mailservers.default'));
            $finalize->handle(['name' => config('app.name'), 'theme' => config('webmail.default_theme'),
                'max_attachment_bytes' => config('webmail.max_attachment_bytes'), 'default_profile' => config('mailservers.default'),
                'profiles' => config('mailservers.profiles')]);
        } catch (Throwable) {
            $this->error('Installation could not complete. Check requirements, database connectivity, approved mail profiles, and writable private configuration. Existing data and keys were preserved.');

            return self::FAILURE;
        }
        $this->info('Kmail installation completed. Setup is now locked.');

        return self::SUCCESS;
    }
}
