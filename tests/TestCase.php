<?php

namespace Tests;

use App\Application\Mail\LiveMailbox;
use App\Contracts\Credentials\MailboxAuthenticator;
use App\Domain\Identity\VerifiedMailbox;
use App\Domain\Mail\MailCapabilities;
use App\Exceptions\CredentialUnavailable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Default feature tests exercise an already configured mail-server deployment.
        // Installation tests explicitly remove or replace these profiles as needed.
        config([
            'mailservers.default' => 'default',
            'mailservers.profiles.default' => [
                'domains' => [],
                'imap' => ['host' => 'imap.example.test', 'port' => 993, 'encryption' => 'implicit_tls'],
                'smtp' => ['host' => 'smtp.example.test', 'port' => 587, 'encryption' => 'starttls'],
                'auth_modes' => ['password'],
                'sieve' => null,
            ],
        ]);
    }

    protected function acceptRemoteMailbox(string $email): void
    {
        $this->mock(LiveMailbox::class)->shouldReceive('quota')->andReturn(['supported' => false]);
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()
            ->andReturn(new VerifiedMailbox('default', $email, $email, new MailCapabilities));
    }

    protected function rejectRemoteMailbox(): void
    {
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()
            ->andThrow(new CredentialUnavailable);
    }
}
