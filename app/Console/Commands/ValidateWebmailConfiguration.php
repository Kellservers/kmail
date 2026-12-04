<?php

namespace App\Console\Commands;

use App\Contracts\Providers\ProfileRegistry;
use App\Exceptions\InvalidMailConfiguration;
use Illuminate\Console\Command;

class ValidateWebmailConfiguration extends Command
{
    protected $signature = 'webmail:config:validate';

    protected $description = 'Validate approved mail profiles and safe credential settings without making network connections';

    public function handle(ProfileRegistry $profiles): int
    {
        $configuration = config('mailservers.profiles', []);
        $keys = is_array($configuration) ? array_keys($configuration) : [];
        $valid = $keys !== [] && in_array(config('mailservers.default'), $keys, true);
        $domains = [];
        foreach ($keys as $key) {
            try {
                $profile = $profiles->get($key);
                foreach ($profile->domains as $domain) {
                    if (isset($domains[$domain])) {
                        $valid = false;
                    }
                    $domains[$domain] = true;
                }
                $this->components->info('Profile validated: '.$key);
            } catch (InvalidMailConfiguration) {
                $this->components->error('A mail profile has invalid endpoints, TLS settings, or authentication modes.');
                $valid = false;
            }
        }
        if (config('session.driver') === 'cookie' || config('mailservers.allow_custom_hosts') !== false
            || config('security.mail.verify_peer') !== true || config('security.mail.require_tls') !== true
            || (int) config('webmail.credentials.session_ttl_seconds') < 1) {
            $valid = false;
        }
        if (! $valid) {
            $this->components->error('Kmail configuration is incomplete or unsafe. No secrets have been displayed.');

            return self::FAILURE;
        }
        $this->components->info('Kmail configuration is valid. Network connectivity and remote authentication have not been tested.');

        return self::SUCCESS;
    }
}
