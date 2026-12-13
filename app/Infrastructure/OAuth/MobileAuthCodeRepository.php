<?php

namespace App\Infrastructure\OAuth;

use Illuminate\Support\Facades\DB;
use Laravel\Passport\Bridge\AuthCodeRepository;
use League\OAuth2\Server\Entities\AuthCodeEntityInterface;

class MobileAuthCodeRepository extends AuthCodeRepository
{
    public function isAuthCodeRevoked(string $codeId): bool
    {
        return DB::table('oauth_auth_codes')->where('id', $codeId)->where('revoked', false)->where('expires_at', '>', now())->doesntExist();
    }

    public function persistNewAuthCode(AuthCodeEntityInterface $authCodeEntity): void
    {
        parent::persistNewAuthCode($authCodeEntity);
        DB::table('oauth_auth_codes')->where('id', $authCodeEntity->getIdentifier())->update(['mobile_grant_id' => request()->attributes->get('mobile_grant')->id, 'expires_at' => now()->addMinute()]);
    }
}
