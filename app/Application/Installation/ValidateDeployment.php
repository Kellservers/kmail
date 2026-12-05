<?php

namespace App\Application\Installation;

use App\Infrastructure\Mail\ConfiguredProfileRegistry;
use Illuminate\Config\Repository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

final class ValidateDeployment
{
    /** @param array<string, mixed> $deployment @return array<string, mixed> */
    public function handle(array $deployment): array
    {
        $data = Validator::make($deployment, [
            'background_access' => ['sometimes', 'boolean'],
            'mail_preset' => ['sometimes', Rule::in(array_keys(config('mailpresets')))],
            'name' => ['required', 'string', 'max:80', 'regex:/^[^\r\n]+$/u'],
            'theme' => ['required', Rule::in(['system', 'light', 'dark'])],
            'max_attachment_bytes' => ['required', 'integer', 'between:1024,104857600'],
            'default_profile' => ['required', 'string', 'max:64'],
            'profiles' => ['required', 'array', 'min:1', 'max:30'],
        ])->validate();
        $registry = new ConfiguredProfileRegistry(new Repository(['mailservers' => ['profiles' => $data['profiles']]]));
        $profiles = [];
        $domains = [];
        foreach (array_keys($data['profiles']) as $key) {
            if (! is_string($key) || ! preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $key)) {
                throw new RuntimeException('Invalid server profile identifier.');
            }
            $profile = $registry->get($key);
            foreach ($profile->domains as $domain) {
                if (isset($domains[$domain])) {
                    throw new RuntimeException('Mailbox domains must map to one approved profile.');
                }
                $domains[$domain] = true;
            }
            $profiles[$key] = ['domains' => $profile->domains, 'auth_modes' => $profile->authModes,
                'imap' => ['host' => $profile->imap->host, 'port' => $profile->imap->port, 'encryption' => $profile->imap->encryption->value],
                'smtp' => ['host' => $profile->smtp->host, 'port' => $profile->smtp->port, 'encryption' => $profile->smtp->encryption->value],
                'sieve' => $profile->sieve ? ['host' => $profile->sieve->host, 'port' => $profile->sieve->port, 'encryption' => $profile->sieve->encryption->value] : null];
        }
        if (! isset($profiles[$data['default_profile']])) {
            throw new RuntimeException('Default server profile is missing.');
        }
        $path = config('webmail.setup.deployment_path');
        $directory = realpath(dirname($path));
        $public = realpath(public_path());
        if ($directory === false || $public === false || $directory === $public || str_starts_with($directory, $public.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Deployment configuration must be stored in an existing private directory outside the public document root.');
        }

        return [...(array_key_exists('background_access', $data) ? ['background_access' => $data['background_access']] : []), 'mail_preset' => $data['mail_preset'] ?? 'custom', 'name' => $data['name'], 'theme' => $data['theme'], 'max_attachment_bytes' => (int) $data['max_attachment_bytes'],
            'default_profile' => $data['default_profile'], 'profiles' => $profiles];
    }
}
