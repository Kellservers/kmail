<?php

namespace App\Application\Mobile;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseMessaging
{
    public function ready(): bool
    {
        return config('services.firebase.push_enabled') === true
            && filled(config('services.firebase.project_id'))
            && is_file((string) config('services.firebase.credentials'));
    }

    /** @param array<string, string> $data */
    public function send(string $fid, array $data): bool
    {
        if (! $this->ready()) {
            throw new RuntimeException('Push delivery is not configured.');
        }
        $project = (string) config('services.firebase.project_id');
        $key = json_decode(file_get_contents(config('services.firebase.credentials')), true, 32, JSON_THROW_ON_ERROR);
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
