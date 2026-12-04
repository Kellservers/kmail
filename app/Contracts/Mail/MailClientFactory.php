<?php

namespace App\Contracts\Mail;

use App\Domain\Identity\AccountContext;

interface MailClientFactory
{
    public function imap(AccountContext $account): ImapClient;

    public function smtp(AccountContext $account): SmtpClient;

    public function sieve(AccountContext $account): SieveClient;
}
