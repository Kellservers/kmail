<?php

namespace App\Application\Mobile;

use App\Application\Admin\NotificationSettings;
use App\Models\MobileGrant;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PushRelay
{
    public function configured(): bool
    {
        $admin = app(NotificationSettings::class)->saved();
        if ($admin !== null && (($admin['mode'] ?? 'direct') !== 'relay' || ! $admin['enabled'])) {
            return false;
        }
        $url = parse_url($this->url());

        return ($url['scheme'] ?? '') === 'https' && ! empty($url['host'])
            && empty($url['user']) && empty($url['pass']) && empty($url['query']) && empty($url['fragment'])
            && strlen($this->token()) >= 32;
    }

    private function url(): string
    {
        return app(NotificationSettings::class)->saved()['relay_url'] ?? (string) config('push-relay.client_url');
    }

    private function token(): string
    {
        return app(NotificationSettings::class)->saved()['relay_token'] ?? (string) config('push-relay.client_token');
    }

    public function register(string $fid, string $account): void
    {
        if ($this->configured()) {
            $result = $this->request('PUT', 'registrations', ['fid' => $fid, 'account_id' => $account, 'project_id' => config('push-relay.project_id')]);
            if (($result['registered'] ?? null) !== true) {
                throw new RuntimeException('The relay did not register this device.');
            }
        }
    }

    public function unregister(string $fid, string $account): void
    {
        if ($this->configured()) {
            $this->request('DELETE', 'registrations', ['fid' => $fid, 'account_id' => $account]);
        }
    }

    public function forgetDevice(string $fid, string $account): void
    {
        if (! $this->configured()) {
            return;
        }
        if (MobileGrant::query()->where('account_id', $account)->where('push_fid_hash', hash('sha256', $fid))->where('push_enabled', true)->whereNull('revoked_at')->exists()) {
            return;
        }
        try {
            $this->unregister($fid, $account);
        } catch (\Throwable) {
            // Local revocation takes effect immediately; the relay record also expires.
        }
    }

    /** @param array<string, string> $data */
    public function send(string $fid, array $data): bool
    {
        $result = $this->request('POST', 'messages', ['fid' => $fid, 'data' => $data]);
        if (! is_bool($result['delivered'] ?? null)) {
            throw new RuntimeException('The relay did not confirm delivery.');
        }

        return $result['delivered'];
    }

    /** @return array<string, mixed> */
    private function request(string $method, string $path, array $body): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('The notification relay is not configured.');
        }
        $installation = app(MobileInstallation::class)->id();
        $response = Http::withToken($this->token())->withHeaders(['X-Kmail-Installation' => $installation])
            ->acceptJson()->connectTimeout(5)->timeout(15)->withoutRedirecting()
            ->send($method, rtrim($this->url(), '/').'/'.$path, ['json' => $body]);
        if (! $response->successful() || ! is_array($response->json('data'))) {
            throw new RuntimeException('The notification relay could not confirm this operation.');
        }

        return $response->json('data');
    }
}
