<?php

namespace App\Infrastructure;

use Illuminate\Contracts\Config\Repository;
use RuntimeException;

final class LoadDeploymentConfiguration
{
    public function handle(Repository $config): void
    {
        $path = $config->get('webmail.setup.deployment_path');
        if (! is_file($path)) {
            return;
        }
        $data = json_decode(file_get_contents($path), true);
        if (! is_array($data) || ($data['version'] ?? null) !== 1) {
            throw new RuntimeException('Kmail deployment configuration is invalid.');
        }
        $mapping = ['name' => ['app.name', 'APP_NAME'], 'theme' => ['webmail.default_theme', 'WEBMAIL_DEFAULT_THEME'],
            'max_attachment_bytes' => ['webmail.max_attachment_bytes', 'WEBMAIL_MAX_ATTACHMENT_BYTES'],
            'default_profile' => ['mailservers.default', 'WEBMAIL_DEFAULT_PROFILE']];
        foreach ($mapping as $field => [$key, $variable]) {
            if (isset($data[$field]) && (($data['managed_by_admin'] ?? false) || $config->get('webmail.environment_overrides.'.$variable) === null)) {
                $config->set($key, $data[$field]);
            }
        }
        if (($data['managed_by_admin'] ?? false) && array_key_exists('background_access', $data)) {
            $config->set('features.background', (bool) $data['background_access']);
            $config->set('webmail.credentials.persistent', (bool) $data['background_access']);
        }
        $config->set('webmail.name', $config->get('app.name', 'Kmail'));
        if (isset($data['profiles']) && is_array($data['profiles'])) {
            $profiles = $data['profiles'];
            foreach ($profiles as $key => &$profile) {
                if ($key !== 'default') {
                    continue;
                }
                foreach (['imap', 'smtp'] as $protocol) {
                    foreach (['host', 'port', 'encryption'] as $field) {
                        $value = $config->get('webmail.environment_overrides.WEBMAIL_'.strtoupper($protocol).'_'.strtoupper($field));
                        if ($value !== null && ! ($data['managed_by_admin'] ?? false)) {
                            $profile[$protocol][$field] = $field === 'port' ? (int) $value : $value;
                        }
                    }
                }
                // The installer owns the saved login-domain policy, including an intentionally empty list.
                if (! array_key_exists('domains', $profile)) {
                    $profile['domains'] = $config->get('mailservers.profiles.'.$key.'.domains', []);
                }
            }
            unset($profile);
            $config->set('mailservers.profiles', $profiles);
        }
    }
}
