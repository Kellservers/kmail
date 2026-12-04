<?php

namespace App\Infrastructure\Mail;

use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Mail\ServerEndpoint;
use App\Domain\Mail\ServerProfile;
use App\Exceptions\InvalidMailConfiguration;
use Illuminate\Contracts\Config\Repository;

final class ConfiguredProfileRegistry implements ProfileRegistry
{
    public function __construct(private Repository $config) {}

    public function get(string $key): ServerProfile
    {
        $profiles = $this->config->get('mailservers.profiles', []);
        $profile = is_array($profiles) ? ($profiles[$key] ?? null) : null;
        if (! is_array($profile)) {
            throw new InvalidMailConfiguration;
        }
        $domains = $profile['domains'] ?? [];
        $authModes = $profile['auth_modes'] ?? ['password'];
        if (! is_array($domains) || ! array_is_list($domains) || ! is_array($authModes) || $authModes === []
            || ! array_is_list($authModes)) {
            throw new InvalidMailConfiguration;
        }
        foreach ($authModes as $mode) {
            if (! is_string($mode) || ! in_array($mode, ['password', 'oauth2'], true)) {
                throw new InvalidMailConfiguration;
            }
        }
        foreach ($domains as $domain) {
            if (! is_string($domain) || filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
                throw new InvalidMailConfiguration;
            }
        }
        if (! is_array($profile['imap'] ?? null) || ! is_array($profile['smtp'] ?? null)
            || (isset($profile['sieve']) && ! is_array($profile['sieve']))) {
            throw new InvalidMailConfiguration;
        }

        return new ServerProfile(
            $key, array_map(strtolower(...), $domains),
            ServerEndpoint::fromArray($profile['imap']), ServerEndpoint::fromArray($profile['smtp']),
            isset($profile['sieve']) ? ServerEndpoint::fromArray($profile['sieve']) : null, $authModes,
        );
    }

    public function forAddress(string $address): ServerProfile
    {
        if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidMailConfiguration;
        }
        $domain = strtolower(substr(strrchr($address, '@'), 1));
        $matches = [];
        $profiles = $this->config->get('mailservers.profiles', []);
        if (! is_array($profiles)) {
            throw new InvalidMailConfiguration;
        }
        foreach ($profiles as $key => $profile) {
            $domains = is_array($profile) ? ($profile['domains'] ?? []) : [];
            if (is_array($domains) && in_array($domain, array_map(fn (mixed $value): ?string => is_string($value) ? strtolower($value) : null, $domains), true)) {
                $matches[] = $key;
            }
        }
        if (count($matches) > 1) {
            throw new InvalidMailConfiguration;
        }
        if (count($matches) === 1) {
            return $this->get($matches[0]);
        }
        $defaultKey = $this->config->get('mailservers.default');
        if (! is_string($defaultKey)) {
            throw new InvalidMailConfiguration;
        }
        $default = $this->get($defaultKey);
        if ($default->domains !== []) {
            throw new InvalidMailConfiguration;
        }

        return $default;
    }
}
