<?php

namespace App\Contracts\Credentials;

use App\Domain\Identity\Credential;
use App\Domain\Identity\VerifiedMailbox;
use App\Domain\Mail\ServerProfile;

interface MailboxAuthenticator
{
    public function authenticate(ServerProfile $profile, string $remoteLogin, #[\SensitiveParameter] Credential $credential): VerifiedMailbox;
}
