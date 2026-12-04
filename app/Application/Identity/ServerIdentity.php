<?php

namespace App\Application\Identity;

use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Mail\ServerProfile;

final class ServerIdentity
{
    public static function fingerprint(ServerProfile $profile): string
    {
        return hash('sha256', json_encode([$profile->key, $profile->imap, $profile->smtp], JSON_THROW_ON_ERROR));
    }

    public static function policyFingerprint(): string
    {
        return hash('sha256', json_encode([config('mailservers.default'), config('mailservers.profiles')], JSON_THROW_ON_ERROR));
    }

    public static function mailbox(string $email, ?ServerProfile $profile = null): string
    {
        return hash('sha256', ($profile ? self::fingerprint($profile) : self::current())."\0".$email);
    }

    public static function current(): string
    {
        return self::fingerprint(app(ProfileRegistry::class)->get(config('mailservers.default')));
    }
}
