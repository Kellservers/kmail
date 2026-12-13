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
    private ?string $installationFixture = null;

    private ?string $notificationEnvironment = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->notificationEnvironment = tempnam(sys_get_temp_dir(), 'kmail-notification-env-');
        config(['webmail.setup.environment_path' => $this->notificationEnvironment]);

        $this->installationFixture = tempnam(sys_get_temp_dir(), 'kmail-installed-');
        config(['webmail.setup.lock_path' => $this->installationFixture]);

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

    protected function tearDown(): void
    {
        if ($this->installationFixture && is_file($this->installationFixture)) {
            unlink($this->installationFixture);
        }
        if ($this->notificationEnvironment && is_file($this->notificationEnvironment)) {
            unlink($this->notificationEnvironment);
        }
        parent::tearDown();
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
