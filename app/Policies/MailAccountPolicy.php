<?php

namespace App\Policies;

use App\Application\Identity\ServerIdentity;
use App\Domain\Identity\AccountStatus;
use App\Models\MailAccount;
use App\Models\User;

class MailAccountPolicy
{
    public function view(User $user, MailAccount $account): bool
    {
        return (int) $user->getKey() === (int) $account->user_id && $account->status !== AccountStatus::Disconnected
            && hash_equals(ServerIdentity::current(), (string) $account->server_fingerprint);
    }
}
