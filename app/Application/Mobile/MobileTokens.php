<?php

namespace App\Application\Mobile;

use App\Models\MobileGrant;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use League\OAuth2\Server\CryptTrait;
use Throwable;

final class MobileTokens
{
    use CryptTrait;

    /** @return array<string, mixed>|null */
    public function payload(#[\SensitiveParameter] string $token): ?array
    {
        $this->setEncryptionKey(Passport::tokenEncryptionKey(app('encrypter')));
        try {
            $payload = json_decode($this->decrypt($token), true, 32, JSON_THROW_ON_ERROR);

            return is_array($payload) ? $payload : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function revoke(MobileGrant $grant): void
    {
        $device = DB::transaction(function () use ($grant): array {
            $locked = MobileGrant::query()->whereKey($grant->id)->lockForUpdate()->firstOrFail();
            $device = [$locked->push_fid, $locked->account_id];
            $locked->update(['revoked_at' => $locked->revoked_at ?? now(), 'credential_secret' => null, 'push_enabled' => false, 'push_fid' => null, 'push_fid_hash' => null]);
            $tokens = DB::table('oauth_access_tokens')->where('mobile_grant_id', $grant->id)->select('id');
            DB::table('oauth_refresh_tokens')->whereIn('access_token_id', $tokens)->update(['revoked' => true]);
            DB::table('oauth_access_tokens')->where('mobile_grant_id', $grant->id)->update(['revoked' => true]);
            DB::table('oauth_auth_codes')->where('mobile_grant_id', $grant->id)->update(['revoked' => true]);

            return $device;
        });
        if ($device[0]) {
            app(PushRelay::class)->forgetDevice($device[0], $device[1]);
        }
    }
}
