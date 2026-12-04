<?php

namespace App\Contracts\Credentials;

use App\Domain\Identity\AccountContext;
use App\Domain\Identity\Credential;

interface CredentialVault
{
    public function put(AccountContext $account, #[\SensitiveParameter] Credential $credential): void;

    public function get(AccountContext $account): Credential;

    public function revoke(AccountContext $account): void;
}
