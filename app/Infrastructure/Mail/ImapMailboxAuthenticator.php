<?php

namespace App\Infrastructure\Mail;

use App\Contracts\Credentials\MailboxAuthenticator;
use App\Domain\Identity\Credential;
use App\Domain\Identity\VerifiedMailbox;
use App\Domain\Mail\Encryption;
use App\Domain\Mail\MailCapabilities;
use App\Domain\Mail\ServerProfile;
use App\Exceptions\CredentialUnavailable;
use App\Exceptions\MailUnavailable;
use Throwable;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Exceptions\AuthFailedException;
use Webklex\PHPIMAP\Exceptions\ImapServerErrorException;

final class ImapMailboxAuthenticator implements MailboxAuthenticator
{
    public function __construct(private ClientManager $clients) {}

    public function authenticate(ServerProfile $profile, string $remoteLogin, #[\SensitiveParameter] Credential $credential): VerifiedMailbox
    {
        if ($credential->kind !== 'password' || ! in_array('password', $profile->authModes, true)) {
            throw new CredentialUnavailable;
        }
        $this->clients->getConfig()->set('options.debug', false);
        $client = $this->clients->make(['host' => $profile->imap->host, 'port' => $profile->imap->port,
            'encryption' => $profile->imap->encryption === Encryption::ImplicitTls ? 'ssl' : 'starttls',
            'validate_cert' => true, 'username' => $remoteLogin, 'password' => $credential->reveal(),
            'protocol' => 'imap', 'authentication' => null, 'timeout' => (int) config('security.mail.operation_timeout_seconds', 30),
            'ssl_options' => app(ProtocolProbe::class)->tlsOptions()]);
        try {
            $client->connect();
        } catch (AuthFailedException|ImapServerErrorException) {
            throw new CredentialUnavailable;
        } catch (Throwable) {
            throw new MailUnavailable;
        } finally {
            try {
                $client->disconnect();
            } catch (Throwable) {
                // Authentication results must not be replaced by a logout failure.
            }
        }

        return new VerifiedMailbox($profile->key, $remoteLogin, $remoteLogin, new MailCapabilities);
    }
}
