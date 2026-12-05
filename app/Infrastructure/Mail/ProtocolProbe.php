<?php

namespace App\Infrastructure\Mail;

use App\Domain\Identity\Credential;
use App\Domain\Mail\Encryption;
use App\Domain\Mail\ServerEndpoint;
use App\Domain\Mail\ServerProfile;
use Symfony\Component\Mailer\Transport\Smtp\Auth\LoginAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\PlainAuthenticator;
use Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\IMAP;

final class ProtocolProbe
{
    /** @return array{dns: bool, tcp: bool, tls: ?bool, message: string} */
    public function connectivity(ServerEndpoint $endpoint): array
    {
        $dns = filter_var($endpoint->host, FILTER_VALIDATE_IP) !== false || gethostbyname($endpoint->host) !== $endpoint->host;
        if (! $dns) {
            return ['dns' => false, 'tcp' => false, 'tls' => null, 'message' => 'DNS resolution failed.'];
        }
        $context = stream_context_create(['ssl' => $this->tlsOptions()]);
        $stream = @stream_socket_client('tcp://'.$endpoint->host.':'.$endpoint->port, $errno, $error, 5, STREAM_CLIENT_CONNECT, $context);
        if (! is_resource($stream)) {
            return ['dns' => true, 'tcp' => false, 'tls' => null, 'message' => 'DNS resolved; TCP connection failed.'];
        }
        stream_set_timeout($stream, 5);
        $tls = null;
        try {
            if ($endpoint->encryption === Encryption::ImplicitTls) {
                stream_context_set_option($stream, 'ssl', 'peer_name', $endpoint->host);
                $tls = @stream_socket_enable_crypto($stream, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT) === true;
            }
        } finally {
            fclose($stream);
        }

        return ['dns' => true, 'tcp' => true, 'tls' => $tls,
            'message' => $tls === true ? 'DNS, TCP, and certificate-verified TLS passed. Authentication has not been tested.'
                : ($tls === false ? 'TCP passed; certificate-verified TLS failed.' : 'DNS and TCP passed. STARTTLS and authentication require the protocol probe.')];
    }

    /** @return array<string, mixed> */
    public function tlsOptions(): array
    {
        $options = ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false];
        if (is_string(config('security.mail.ca_file')) && config('security.mail.ca_file') !== '') {
            $options['cafile'] = config('security.mail.ca_file');
        }

        return $options;
    }

    public function imap(ServerEndpoint $endpoint, string $username, #[\SensitiveParameter] Credential $credential): Client
    {
        $manager = new ClientManager(['options' => ['message_key' => 'uid', 'debug' => false, 'fetch' => IMAP::FT_PEEK, 'sequence' => IMAP::ST_UID, 'fetch_body' => false]]);

        return $manager->make([
            'host' => $endpoint->host, 'port' => $endpoint->port, 'protocol' => 'imap',
            'encryption' => $endpoint->encryption === Encryption::ImplicitTls ? 'ssl' : 'starttls',
            'validate_cert' => true, 'username' => $username, 'password' => $credential->reveal(),
            'authentication' => $credential->kind === 'oauth2' ? 'oauth' : null,
            'timeout' => (int) config('security.mail.operation_timeout_seconds', 30),
            'ssl_options' => $this->tlsOptions(),
        ]);
    }

    public function smtp(ServerEndpoint $endpoint, string $username, #[\SensitiveParameter] Credential $credential): EsmtpTransport
    {
        $authenticators = $credential->kind === 'oauth2' ? [new XOAuth2Authenticator] : [new LoginAuthenticator, new PlainAuthenticator];
        $transport = new EsmtpTransport($endpoint->host, $endpoint->port, $endpoint->encryption === Encryption::ImplicitTls,
            authenticators: $authenticators);
        $transport->setRequireTls(true)->setUsername($username)->setPassword($credential->reveal());
        $transport->getStream()->setTimeout((float) config('security.mail.operation_timeout_seconds', 30));
        $transport->getStream()->setStreamOptions(['ssl' => $this->tlsOptions()]);

        return $transport;
    }

    /** @return array{imap: array<string, mixed>, smtp: array<string, mixed>} */
    public function authenticate(ServerProfile $profile, string $username, #[\SensitiveParameter] Credential $credential): array
    {
        $imap = $this->imap($profile->imap, $username, $credential);
        $smtp = $this->smtp($profile->smtp, $username, $credential);
        $result = [];
        try {
            $imap->connect();
            $capabilities = $imap->getConnection()->getCapabilities()->validatedData();
            $folders = $imap->getFolders(false);
            $result['imap'] = ['authenticated' => true, 'folder_count' => $folders->count(), 'capabilities' => $capabilities];
        } catch (Throwable) {
            $result['imap'] = ['authenticated' => false, 'message' => 'IMAP authentication or TLS verification failed.'];
        } finally {
            try {
                $imap->disconnect();
            } catch (Throwable) {
            }
        }
        try {
            $smtp->start();
            // Verify an AUTH success response rather than treating a successful greeting as authentication.
            $smtp->executeCommand("RSET\r\n", [250]);
            $authenticated = preg_match('/< 235[ -]/', $smtp->getStream()->getDebug()) === 1;
            $result['smtp'] = ['connected' => true, 'authenticated' => $authenticated, 'message' => $authenticated ? 'Certificate-verified TLS and SMTP authentication passed. Delivery was not tested.' : 'TLS passed, but SMTP authentication was not confirmed.'];
        } catch (Throwable) {
            $result['smtp'] = ['connected' => false, 'authenticated' => false, 'message' => 'SMTP authentication or TLS verification failed.'];
        } finally {
            try {
                $smtp->stop();
            } catch (Throwable) {
            }
        }

        return $result;
    }
}
