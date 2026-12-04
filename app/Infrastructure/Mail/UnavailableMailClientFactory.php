<?php

namespace App\Infrastructure\Mail;

use App\Contracts\Mail\ImapClient;
use App\Contracts\Mail\MailClientFactory;
use App\Contracts\Mail\SieveClient;
use App\Contracts\Mail\SmtpClient;
use App\Domain\Identity\AccountContext;
use App\Exceptions\MailUnavailable;

final class UnavailableMailClientFactory implements MailClientFactory
{
    public function imap(AccountContext $account): ImapClient
    {
        throw new MailUnavailable;
    }

    public function smtp(AccountContext $account): SmtpClient
    {
        throw new MailUnavailable;
    }

    public function sieve(AccountContext $account): SieveClient
    {
        throw new MailUnavailable;
    }
}
