<?php

namespace App\Domain\Identity;

use App\Domain\Mail\MailCapabilities;

final readonly class VerifiedMailbox
{
    public function __construct(
        public string $profileKey,
        public string $remoteLogin,
        public string $displayAddress,
        public MailCapabilities $capabilities,
    ) {}
}
