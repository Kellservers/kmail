<?php

namespace App\Domain\Identity;

use App\Domain\Mail\MailCapabilities;

final readonly class AccountContext
{
    public function __construct(
        public string $accountId,
        public int $userId,
        public string $profileKey,
        public string $remoteLogin,
        public MailCapabilities $capabilities,
    ) {}
}
