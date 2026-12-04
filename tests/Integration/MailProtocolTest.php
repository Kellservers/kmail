<?php

namespace Tests\Integration;

use App\Contracts\Credentials\MailboxAuthenticator;
use App\Domain\Identity\Credential;
use App\Domain\Mail\Encryption;
use App\Domain\Mail\ServerEndpoint;
use App\Domain\Mail\ServerProfile;
use App\Exceptions\CredentialUnavailable;
use App\Exceptions\MailUnavailable;
use App\Infrastructure\Mail\ProtocolProbe;
use DateTimeImmutable;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;
use Webklex\PHPIMAP\Exceptions\ConnectionFailedException;
use Webklex\PHPIMAP\Exceptions\ImapServerErrorException;
use Webklex\PHPIMAP\IMAP;

class MailProtocolTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('KMAIL_MAIL_INTEGRATION') !== '1') {
            $this->markTestSkipped('Run python3 tests/Fixtures/mail/run.py for disposable live mail checks.');
        }
        config(['security.mail.ca_file' => getenv('KMAIL_FIXTURE_CA'), 'security.mail.operation_timeout_seconds' => 5]);
    }

    private function endpoint(string $protocol, Encryption $encryption = Encryption::ImplicitTls): ServerEndpoint
    {
        return new ServerEndpoint('localhost', (int) getenv('KMAIL_FIXTURE_'.strtoupper($protocol)), $encryption);
    }

    public function test_authenticated_smtp_delivers_mime_that_can_be_fetched_and_flagged_by_imap_uid(): void
    {
        $probe = $this->app->make(ProtocolProbe::class);
        $credential = new Credential('password', 'fixture-password', new DateTimeImmutable('+5 minutes'));
        $smtp = $probe->smtp($this->endpoint('smtps'), 'fixture@localhost', $credential);
        $imap = $probe->imap($this->endpoint('imaps'), 'fixture@localhost', $credential);
        $subject = 'Kmail fixture '.bin2hex(random_bytes(8));
        $email = (new Email)->from('fixture@localhost')->to('fixture@localhost')->subject($subject)
            ->text('Plain message body')->html('<p>HTML message body</p>')->attach('fixture attachment', 'fixture.txt', 'text/plain');
        try {
            $smtp->send($email, new Envelope(new Address('fixture@localhost'), [new Address('fixture@localhost')]));
            $imap->connect();
            $this->assertNotEmpty($imap->getConnection()->getCapabilities()->validatedData());
            $this->assertNotEmpty($imap->getFolders(false));
            $status = $imap->getConnection()->selectFolder('INBOX')->validatedData();
            $this->assertNotEmpty($status);
            $messages = $imap->getFolderByPath('INBOX')->query()->all()->setFetchBody(true)->get();
            $message = $messages->first(fn ($message) => (string) $message->getSubject() === $subject);
            $this->assertNotNull($message);
            $uid = (int) $message->getUid();
            $this->assertGreaterThan(0, $uid);
            $this->assertStringContainsString('Plain message body', $message->getTextBody());
            $this->assertSame('fixture attachment', $message->getAttachments()->first()->getContent());
            $imap->getConnection()->store(['\\Seen'], $uid, mode: '+', uid: IMAP::ST_UID)->validatedData();
            $this->assertNotEmpty($imap->getConnection()->fetch(['FLAGS'], [$uid], uid: IMAP::ST_UID)->validatedData());
            $chunks = $imap->getConnection()->fetch(['UID', 'BODY.PEEK[]<0.64>'], [$uid], uid: IMAP::ST_UID)->validatedData();
            $chunk = $chunks[$uid]['BODY[]<0>'] ?? null;
            $this->assertIsString($chunk);
            $this->assertSame(64, strlen($chunk));
            $folder = 'Kmail-'.bin2hex(random_bytes(4));
            $imap->createFolder($folder, false);
            $imap->getConnection()->copyMessage($folder, $uid, uid: IMAP::ST_UID)->validatedData();
            $this->assertSame(1, $imap->getConnection()->folderStatus($folder)->validatedData()['messages']);
        } finally {
            $smtp->stop();
            $imap->disconnect();
        }
    }

    public function test_imap_starttls_authenticates_with_certificate_verification(): void
    {
        $probe = $this->app->make(ProtocolProbe::class);
        $imap = $probe->imap($this->endpoint('imap', Encryption::StartTls), 'fixture@localhost', new Credential('password', 'fixture-password', new DateTimeImmutable('+5 minutes')));
        try {
            $imap->connect();
            $this->assertNotEmpty($imap->getConnection()->getCapabilities()->validatedData());
        } finally {
            $imap->disconnect();
        }
    }

    public function test_smtp_starttls_establishes_a_verified_authenticated_session(): void
    {
        $smtp = $this->app->make(ProtocolProbe::class)->smtp($this->endpoint('smtp', Encryption::StartTls), 'fixture@localhost', new Credential('password', 'fixture-password', new DateTimeImmutable('+5 minutes')));
        try {
            $smtp->start();
            $debug = $smtp->getStream()->getDebug();
            $this->assertStringContainsString('STARTTLS', $debug);
            $this->assertStringContainsString('235', $debug);
        } finally {
            $smtp->stop();
        }
    }

    public function test_imap_rejects_invalid_credentials(): void
    {
        $imap = $this->app->make(ProtocolProbe::class)->imap($this->endpoint('imaps'), 'fixture@localhost', new Credential('password', 'wrong-password', new DateTimeImmutable('+5 minutes')));
        $this->expectException(ImapServerErrorException::class);
        try {
            $imap->connect();
        } finally {
            $imap->disconnect();
        }
    }

    public function test_imap_rejects_an_untrusted_certificate(): void
    {
        config(['security.mail.ca_file' => null]);
        $imap = $this->app->make(ProtocolProbe::class)->imap($this->endpoint('imaps'), 'fixture@localhost', new Credential('password', 'fixture-password', new DateTimeImmutable('+5 minutes')));
        $this->expectException(ConnectionFailedException::class);
        try {
            $imap->connect();
        } finally {
            $imap->disconnect();
        }
    }

    public function test_smtp_rejects_invalid_credentials(): void
    {
        $smtp = $this->app->make(ProtocolProbe::class)->smtp($this->endpoint('smtps'), 'fixture@localhost', new Credential('password', 'wrong-password', new DateTimeImmutable('+5 minutes')));
        $this->expectException(TransportException::class);
        try {
            $smtp->start();
        } finally {
            $smtp->stop();
        }
    }

    public function test_smtp_rejects_an_untrusted_certificate(): void
    {
        config(['security.mail.ca_file' => null]);
        $smtp = $this->app->make(ProtocolProbe::class)->smtp($this->endpoint('smtps'), 'fixture@localhost', new Credential('password', 'fixture-password', new DateTimeImmutable('+5 minutes')));
        $this->expectException(TransportException::class);
        try {
            $smtp->start();
        } finally {
            $smtp->stop();
        }
    }

    public function test_operator_probe_reports_verified_authentication_without_exposing_credentials(): void
    {
        $profile = new ServerProfile('fixture', ['localhost'], $this->endpoint('imaps'), $this->endpoint('smtps'), null, ['password']);

        $result = $this->app->make(ProtocolProbe::class)->authenticate($profile, 'fixture@localhost', new Credential('password', 'fixture-password', new DateTimeImmutable('+5 minutes')));

        $this->assertTrue($result['imap']['authenticated']);
        $this->assertTrue($result['smtp']['authenticated']);
        $this->assertStringNotContainsString('fixture-password', json_encode($result));
    }

    public function test_production_mailbox_authenticator_verifies_implicit_tls_and_starttls_logins(): void
    {
        $authenticator = $this->app->make(MailboxAuthenticator::class);
        foreach (['imaps' => Encryption::ImplicitTls, 'imap' => Encryption::StartTls] as $protocol => $encryption) {
            $profile = new ServerProfile('default', [], $this->endpoint($protocol, $encryption), $this->endpoint('smtps'), null, ['password']);

            $verified = $authenticator->authenticate($profile, 'fixture@localhost', new Credential('password', 'fixture-password', new DateTimeImmutable('+5 minutes')));

            $this->assertSame('fixture@localhost', $verified->remoteLogin);
            $this->assertSame('default', $verified->profileKey);
        }
    }

    public function test_production_mailbox_authenticator_rejects_wrong_passwords(): void
    {
        $profile = new ServerProfile('default', [], $this->endpoint('imaps'), $this->endpoint('smtps'), null, ['password']);

        $this->expectException(CredentialUnavailable::class);
        $this->app->make(MailboxAuthenticator::class)->authenticate($profile, 'fixture@localhost', new Credential('password', 'wrong-password', new DateTimeImmutable('+5 minutes')));
    }

    public function test_production_mailbox_authenticator_rejects_untrusted_certificates(): void
    {
        $profile = new ServerProfile('default', [], $this->endpoint('imaps'), $this->endpoint('smtps'), null, ['password']);
        config(['security.mail.ca_file' => null]);

        $this->expectException(MailUnavailable::class);
        $this->app->make(MailboxAuthenticator::class)->authenticate($profile, 'fixture@localhost', new Credential('password', 'fixture-password', new DateTimeImmutable('+5 minutes')));
    }
}
