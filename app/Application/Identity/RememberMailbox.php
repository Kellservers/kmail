<?php

namespace App\Application\Identity;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

final class RememberMailbox
{
    public const COOKIE = 'kmail_remember';

    public function remember(Request $request): void
    {
        $this->forget($request);
        $token = Str::random(64);
        $expires = now()->addDays(30);
        Cache::put($this->key($token), Crypt::encryptString(json_encode([
            'user_id' => $request->user('web')->id,
            'account_id' => $request->session()->get('webmail.account_id'),
            'policy' => ServerIdentity::policyFingerprint(),
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
            'expires_at' => $expires->getTimestamp(),
        ], JSON_THROW_ON_ERROR)), $expires);
        Cookie::queue(Cookie::make(self::COOKIE, $token, 30 * 24 * 60, '/', null, $request->isSecure() || config('session.secure') === true, true, false, 'lax'));
    }

    public function retrieve(Request $request): ?array
    {
        $token = $request->cookie(self::COOKIE);
        if (! is_string($token) || ! preg_match('/^[a-zA-Z0-9]{64}$/', $token)) {
            return null;
        }
        $encrypted = Cache::get($this->key($token));
        if (! is_string($encrypted)) {
            return null;
        }
        try {
            $record = json_decode(Crypt::decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            $this->forget($request);

            return null;
        }
        if (! is_array($record) || ($record['expires_at'] ?? 0) <= now()->getTimestamp()
            || ! hash_equals(ServerIdentity::policyFingerprint(), (string) ($record['policy'] ?? ''))) {
            $this->forget($request);

            return null;
        }

        return $record;
    }

    public function forget(Request $request): void
    {
        $token = $request->cookie(self::COOKIE);
        if (is_string($token) && strlen($token) === 64) {
            Cache::forget($this->key($token));
        }
        Cookie::queue(Cookie::forget(self::COOKIE, '/'));
    }

    private function key(string $token): string
    {
        return 'kmail.remember.'.hash('sha256', $token);
    }
}
