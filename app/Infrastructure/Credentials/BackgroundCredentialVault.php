<?php

namespace App\Infrastructure\Credentials;

use App\Contracts\Credentials\CredentialVault;
use App\Domain\Identity\AccountContext;
use App\Domain\Identity\Credential;
use App\Exceptions\CredentialUnavailable;
use App\Models\AccountCredential;
use App\Models\MailAccount;
use DateTimeImmutable;
use LogicException;

final class BackgroundCredentialVault implements CredentialVault
{
    public function get(AccountContext $account): Credential
    {
        if (config('features.background') !== true || config('webmail.credentials.persistent') !== true) {
            throw new CredentialUnavailable;
        }
        if (! MailAccount::query()->whereKey($account->accountId)->where('user_id', $account->userId)->where('status', 'connected')->exists()) {
            throw new CredentialUnavailable;
        }
        $stored = AccountCredential::query()->where('account_id', $account->accountId)->whereNull('revoked_at')->where('expires_at', '>', now())->latest()->first();
        if (! $stored) {
            throw new CredentialUnavailable;
        }

        return new Credential($stored->kind, $stored->secret, new DateTimeImmutable($stored->expires_at->toIso8601String()));
    }

    public function put(AccountContext $account, #[\SensitiveParameter] Credential $credential): void
    {
        throw new LogicException('Background access must be explicitly enabled in mailbox settings.');
    }

    public function revoke(AccountContext $account): void
    {
        AccountCredential::query()->where('account_id', $account->accountId)->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }
}
