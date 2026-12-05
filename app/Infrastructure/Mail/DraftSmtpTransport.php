<?php

namespace App\Infrastructure\Mail;

use App\Application\Mail\MailFolderResolver;
use App\Contracts\Credentials\CredentialVault;
use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Identity\AccountContext;
use Symfony\Component\Mime\Email;
use Throwable;

class DraftSmtpTransport
{
    public function __construct(private CredentialVault $vault, private ProfileRegistry $profiles, private ProtocolProbe $probe) {}

    public function deliver(AccountContext $account, Email $email): array
    {
        $credential = $this->vault->get($account);
        $profile = $this->profiles->get($account->profileKey);
        $smtp = $this->probe->smtp($profile->smtp, $account->remoteLogin, $credential);
        try {
            try {
                $smtp->start();
            } catch (Throwable) {
                return ['state' => 'failed'];
            }
            try {
                $smtp->send($email);
            } catch (Throwable) {
                return ['state' => 'uncertain'];
            }
        } finally {
            try {
                $smtp->stop();
            } catch (Throwable) {
            }
        }

        return ['state' => $this->appendSent($account, $email->toString(), $email->getHeaders()->get('Message-ID')?->getBodyAsString()) ? 'complete' : 'sent_copy_pending'];
    }

    public function appendSent(AccountContext $account, string $mime, ?string $messageId = null): bool
    {
        $imap = null;
        try {
            $credential = $this->vault->get($account);
            $profile = $this->profiles->get($account->profileKey);
            $imap = $this->probe->imap($profile->imap, $account->remoteLogin, $credential);
            $imap->connect();
            $folder = app(MailFolderResolver::class)->resolve($imap, 'sent', $account->accountId);
            if (! $folder) {
                return false;
            }
            if ($messageId) {
                $imap->openFolder($folder->path);
                $matches = $imap->getConnection()->search(['HEADER', 'Message-ID', $imap->getConnection()->escapeString(trim($messageId, '<> '))])->validatedData();
                if ($matches !== []) {
                    return true;
                }
            }
            $folder->appendMessage($mime, ['\\Seen']);
        } catch (Throwable) {
            return false;
        } finally {
            try {
                $imap?->disconnect();
            } catch (Throwable) {
            }
        }

        return true;
    }
}
