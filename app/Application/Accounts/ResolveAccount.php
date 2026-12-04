<?php

namespace App\Application\Accounts;

use App\Domain\Identity\AccountContext;
use App\Domain\Mail\MailCapabilities;
use App\Models\User;
use Illuminate\Contracts\Auth\Access\Gate;

final class ResolveAccount
{
    public function __construct(private Gate $gate) {}

    public function handle(User $user, string $accountId): AccountContext
    {
        $account = $user->mailAccounts()->whereKey($accountId)->firstOrFail();

        $this->gate->forUser($user)->authorize('view', $account);

        return new AccountContext(
            $account->getKey(), (int) $user->getKey(), $account->profile_key,
            $account->remote_login, MailCapabilities::fromArray($account->capabilities ?? []),
        );
    }
}
