<?php

namespace App\Application\Mobile;

use App\Application\Admin\NotificationSettings;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseMessaging
{
    public function projectId(): ?string
    {
        return app(NotificationSettings::class)->saved()['project_id'] ?? config('services.firebase.project_id');
    }

    public function ready(): bool
    {
        return app(PushRelay::class)->configured() || $this->directReady();
    }

    public function directReady(): bool
    {
        $admin = app(NotificationSettings::class)->saved();
        if ($admin !== null) {
            return ($admin['mode'] ?? 'direct') === 'direct' && ($admin['enabled'] ?? false) === true && ! empty($admin['credentials'])
                && ($admin['project_id'] ?? null) === config('mobile.firebase_project_id');
        }
        if (config('services.firebase.push_enabled') !== true || ! filled(config('services.firebase.project_id'))) {
            return false;
        }
        if (config('services.firebase.workload_identity') === true) {
            return true;
        }
        try {
            $path = (string) config('services.firebase.credentials');
            if (! is_file($path)) {
                return false;
            }
            $key = json_decode(file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);

            return ($key['project_id'] ?? null) === config('services.firebase.project_id')
                && ! empty($key['client_email']) && ! empty($key['private_key']) && ! empty($key['private_key_id']);
        } catch (\Throwable) {
            return false;
        }
    }

    /** @param array<string, string> $data */
    public function send(string $fid, array $data): bool
    {
        if (app(PushRelay::class)->configured()) {
            return app(PushRelay::class)->send($fid, $data);
        }

        return $this->sendDirect($fid, $data);
    }

    /** @param array<string, string> $data */
    public function sendDirect(string $fid, array $data): bool
    {
        if (! $this->directReady()) {
            throw new RuntimeException('Push delivery is not configured.');
        }
        $admin = app(NotificationSettings::class)->saved();
        $project = (string) $this->projectId();
        if ($admin === null && config('services.firebase.workload_identity') === true) {
            $cacheKey = 'kmail.fcm.workload.'.hash('sha256', $project);
            $access = Cache::get($cacheKey);
            if (! is_string($access) || $access === '') {
                $response = Http::withHeaders(['Metadata-Flavor' => 'Google'])->connectTimeout(2)->timeout(5)->withoutRedirecting()
                    ->get('http://metadata.google.internal/computeMetadata/v1/instance/service-accounts/default/token');
                $access = $response->json('access_token');
                if (! $response->successful() || ! is_string($access) || $access === '') {
                    throw new RuntimeException('Cloud service identity authentication failed.');
                }
                // Metadata tokens can already be partway through their lifetime.
                Cache::put($cacheKey, $access, max(1, min(3000, (int) $response->json('expires_in', 3600) - 60)));
            }
        } else {
            $key = $admin['credentials'] ?? json_decode(file_get_contents(config('services.firebase.credentials')), true, 32, JSON_THROW_ON_ERROR);
            if (($key['project_id'] ?? null) !== $project || empty($key['client_email']) || empty($key['private_key']) || empty($key['private_key_id'])) {
                throw new RuntimeException('Push credentials do not match this project.');
            }
            $cacheKey = 'kmail.fcm.access.'.hash('sha256', $key['private_key_id']);
            $access = Cache::remember($cacheKey, 3300, function () use ($key): string {
                $assertion = JWT::encode(['iss' => $key['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                    'aud' => 'https://oauth2.googleapis.com/token', 'iat' => now()->timestamp - 5, 'exp' => now()->addHour()->timestamp], $key['private_key'], 'RS256', $key['private_key_id']);
                $response = Http::asForm()->connectTimeout(5)->timeout(15)->withoutRedirecting()->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $assertion,
                ]);
                $access = $response->json('access_token');
                if (! $response->successful() || ! is_string($access) || $access === '') {
                    throw new RuntimeException('Push server authentication failed.');
                }

                return $access;
            });
        }
        $response = Http::withToken($access)->connectTimeout(5)->timeout(15)->withoutRedirecting()
            ->post('https://fcm.googleapis.com/v1/projects/'.rawurlencode($project).'/messages:send', ['message' => [
                'fid' => $fid,
                'notification' => ['title' => 'Kmail', 'body' => 'New mail is available.'],
                'data' => $data,
                'android' => ['priority' => 'HIGH', 'ttl' => '3600s', 'collapse_key' => substr(hash('sha256', $data['account_id']), 0, 32),
                    'notification' => ['channel_id' => 'kmail_mail', 'icon' => 'ic_stat_kmail', 'visibility' => 'PRIVATE']],
                'apns' => ['headers' => ['apns-push-type' => 'alert', 'apns-priority' => '10', 'apns-collapse-id' => substr(hash('sha256', $data['account_id']), 0, 32)],
                    'payload' => ['aps' => ['sound' => 'default']]],
            ]]);
        if ($response->successful()) {
            return true;
        }
        foreach ($response->json('error.details', []) as $detail) {
            if (($detail['errorCode'] ?? null) === 'UNREGISTERED') {
                return false;
            }
        }
        if ($response->status() === 401) {
            Cache::forget($cacheKey);
        }
        throw new RuntimeException('Push delivery failed; registration will be retried.');
    }
}
