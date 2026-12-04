<?php

namespace App\Infrastructure\Mail;

use App\Contracts\Credentials\MailboxAuthenticator;
use App\Domain\Identity\Credential;
use App\Domain\Identity\VerifiedMailbox;
use App\Domain\Mail\ServerProfile;
use App\Exceptions\MailUnavailable;

final class UnavailableMailboxAuthenticator implements MailboxAuthenticator
{
    public function authenticate(ServerProfile $profile, string $remoteLogin, #[\SensitiveParameter] Credential $credential): VerifiedMailbox
    {
        throw new MailUnavailable;
    }
}
