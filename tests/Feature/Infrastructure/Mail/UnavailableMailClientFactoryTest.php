<?php

namespace Tests\Feature\Infrastructure\Mail;

use App\Contracts\Credentials\MailboxAuthenticator;
use App\Contracts\Mail\MailClientFactory;
use App\Domain\Identity\AccountContext;
use App\Domain\Identity\Credential;
use App\Domain\Mail\Encryption;
use App\Domain\Mail\MailCapabilities;
use App\Domain\Mail\ServerEndpoint;
use App\Domain\Mail\ServerProfile;
use App\Exceptions\MailUnavailable;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UnavailableMailClientFactoryTest extends TestCase
{
    public static function protocols(): array
    {
        return ['imap' => ['imap'], 'smtp' => ['smtp'], 'sieve' => ['sieve']];
    }

    #[DataProvider('protocols')]
    public function test_unconfigured_transports_fail_explicitly(string $protocol): void
    {
        $context = new AccountContext('account', 1, 'default', 'user@example.test', new MailCapabilities);

        $this->expectException(MailUnavailable::class);
        $this->app->make(MailClientFactory::class)->{$protocol}($context);
    }

    public function test_unconfigured_authentication_cannot_claim_remote_success(): void
    {
        $endpoint = new ServerEndpoint('mail.example.test', 993, Encryption::ImplicitTls);
        $profile = new ServerProfile('default', ['example.test'], $endpoint, $endpoint, null, ['password']);

        $this->expectException(MailUnavailable::class);
        $this->app->make(MailboxAuthenticator::class)->authenticate($profile, 'user@example.test', new Credential('password', 'secret', new DateTimeImmutable('+1 hour')));
    }
}
