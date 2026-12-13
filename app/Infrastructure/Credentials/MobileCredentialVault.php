<?php

namespace App\Infrastructure\Credentials;

use App\Contracts\Credentials\CredentialVault;
use App\Domain\Identity\AccountContext;
use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\Credential;
use App\Exceptions\CredentialUnavailable;
use App\Models\MobileGrant;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use LogicException;

final class MobileCredentialVault implements CredentialVault
{
    public function __construct(private Request $request) {}

    public function get(AccountContext $account): Credential
    {
        $id = $this->request->attributes->get('mobile_grant')?->id;
        $grant = $id ? MobileGrant::query()->whereKey($id)->where('account_id', $account->accountId)->where('user_id', $account->userId)->whereNull('revoked_at')->first() : null;
        try {
            $secret = $grant?->credential_secret;
        } catch (DecryptException) {
            throw new CredentialUnavailable;
        }
        if (! $grant || $grant->account?->status !== AccountStatus::Connected || ! $secret || ($grant->credential_expires_at && $grant->credential_expires_at->isPast())) {
            throw new CredentialUnavailable;
        }

        return new Credential($grant->credential_kind, $secret, ($grant->credential_expires_at ?? now()->addMinutes(10))->toDateTimeImmutable());
    }

    public function put(AccountContext $account, #[\SensitiveParameter] Credential $credential): void
    {
        throw new LogicException('Mobile credentials require browser authorization.');
    }

    public function revoke(AccountContext $account): void
    {
        throw new LogicException('Revoke mobile authority through the device grant service.');
    }
}
