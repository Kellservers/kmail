<?php

namespace Tests\Feature\Mail;

use App\Domain\Identity\Credential;
use App\Domain\Mail\Encryption;
use App\Domain\Mail\ServerEndpoint;
use App\Infrastructure\Mail\ProtocolProbe;
use DateTimeImmutable;
use Tests\TestCase;

class ProtocolProbeTest extends TestCase
{
    public function test_smtp_requires_tls_and_certificate_verification(): void
    {
        $probe = $this->app->make(ProtocolProbe::class);
        $smtp = $probe->smtp(new ServerEndpoint('mail.example.test', 587, Encryption::StartTls), 'user@example.test', new Credential('password', 'test-password', new DateTimeImmutable('+1 hour')));

        $this->assertTrue($smtp->isTlsRequired());
        $this->assertSame(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false]], $smtp->getStream()->getStreamOptions());
    }

    public function test_an_operator_ca_bundle_preserves_verification(): void
    {
        config(['security.mail.ca_file' => '/private/fixture-ca.pem']);

        $this->assertSame(['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false, 'cafile' => '/private/fixture-ca.pem'], $this->app->make(ProtocolProbe::class)->tlsOptions());
    }

    public function test_oauth_credentials_select_xoauth_without_relaxing_tls(): void
    {
        $probe = $this->app->make(ProtocolProbe::class);
        $imap = $probe->imap(new ServerEndpoint('imap.example.test', 993, Encryption::ImplicitTls), 'user@example.test', new Credential('oauth2', 'test-token', new DateTimeImmutable('+1 hour')));

        $this->assertSame('oauth', $imap->getAccountConfig()['authentication']);
        $this->assertTrue($imap->getAccountConfig()['validate_cert']);
        $this->assertSame('ssl', $imap->getAccountConfig()['encryption']);
    }
}
