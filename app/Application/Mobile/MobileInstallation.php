<?php

namespace App\Application\Mobile;

use App\Application\Installation\InstallationStatus;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;

final class MobileInstallation
{
    public function issuer(): string
    {
        $issuer = rtrim((string) config('app.url'), '/');
        $url = parse_url($issuer);
        abort_unless(($url['scheme'] ?? '') === 'https' && ! empty($url['host']) && empty($url['user']) && empty($url['pass']) && empty($url['query']) && empty($url['fragment']) && empty($url['path']), 503, 'Mobile access requires a canonical HTTPS installation origin.');

        return $issuer;
    }

    public function id(): string
    {
        return (string) DB::table('mobile_installations')->where('id', 1)->value('installation_id');
    }

    public function ready(): bool
    {
        $installation = app(InstallationStatus::class);

        if (! $installation->installed() || ! $installation->serverConfigured() || ! filled(config('mobile.callback_origin')) || ! is_file(Passport::keyPath('oauth-private.key')) || ! is_file(Passport::keyPath('oauth-public.key'))) {
            return false;
        }
        foreach (config('mobile.clients') as $platform => $definition) {
            $client = Client::query()->whereKey($definition['id'])->where('revoked', false)->whereNull('secret')->first();
            if (! $client || $client->redirect_uris !== [$this->callback($platform)] || $client->grant_types !== ['authorization_code', 'refresh_token']) {
                return false;
            }
        }

        return true;
    }

    public function callback(string $platform): string
    {
        $origin = rtrim((string) config('mobile.callback_origin'), '/');
        $parts = parse_url($origin);
        abort_unless(($parts['scheme'] ?? '') === 'https' && ! empty($parts['host']) && empty($parts['path']) && empty($parts['query']) && empty($parts['fragment']) && empty($parts['user']) && empty($parts['pass']), 503, 'The official mobile callback origin is not configured.');
        abort_unless(isset(config('mobile.clients')[$platform]), 400);

        return $origin.config('mobile.clients.'.$platform.'.path');
    }
}
