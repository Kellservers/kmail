<?php

namespace App\Infrastructure\Credentials;

use App\Contracts\Credentials\CredentialVault;
use App\Domain\Identity\AccountContext;
use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\Credential;
use App\Exceptions\CredentialUnavailable;
use App\Models\MailAccount;
use DateTimeImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Session\Session;
use JsonException;

final class SessionCredentialVault implements CredentialVault
{
    public function __construct(private Session $session, private Encrypter $encrypter, private Repository $config) {}

    public function put(AccountContext $account, #[\SensitiveParameter] Credential $credential): void
    {
        $this->assertAccessible($account);
        $expiresAt = min($credential->expiresAt->getTimestamp(), now()->getTimestamp() + max(1, (int) $this->config->get('webmail.credentials.session_ttl_seconds')));
        if ($expiresAt <= now()->getTimestamp()) {
            throw new CredentialUnavailable;
        }
        $payload = json_encode([
            'user_id' => $account->userId, 'account_id' => $account->accountId,
            'kind' => $credential->kind, 'secret' => $credential->reveal(), 'expires_at' => $expiresAt,
        ], JSON_THROW_ON_ERROR);
        $this->session->put($this->key($account), $this->encrypter->encryptString($payload));
    }

    public function get(AccountContext $account): Credential
    {
        $this->assertAccessible($account);
        $encrypted = $this->session->get($this->key($account));
        try {
            $payload = is_string($encrypted) ? json_decode($this->encrypter->decryptString($encrypted), true, flags: JSON_THROW_ON_ERROR) : null;
        } catch (DecryptException|JsonException) {
            $payload = null;
        }
        if (! is_array($payload) || ($payload['user_id'] ?? null) !== $account->userId
            || ($payload['account_id'] ?? null) !== $account->accountId
            || ! is_int($payload['expires_at'] ?? null) || $payload['expires_at'] <= now()->getTimestamp()
            || ! is_string($payload['kind'] ?? null) || ! is_string($payload['secret'] ?? null)) {
            $this->revoke($account);
            throw new CredentialUnavailable;
        }

        return new Credential($payload['kind'], $payload['secret'], (new DateTimeImmutable)->setTimestamp($payload['expires_at']));
    }

    public function revoke(AccountContext $account): void
    {
        $this->session->forget($this->key($account));
    }

    private function key(AccountContext $account): string
    {
        return 'webmail.credentials.'.$account->accountId;
    }

    private function assertAccessible(AccountContext $account): void
    {
        if ($this->config->get('session.driver') === 'cookie'
            || ! MailAccount::query()->whereKey($account->accountId)->where('user_id', $account->userId)
                ->where('status', AccountStatus::Connected->value)->exists()) {
            throw new CredentialUnavailable;
        }
    }
}
