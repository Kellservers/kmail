<?php

namespace App\Application\Mail;

use App\Domain\Identity\AccountContext;
use App\Domain\Mail\Capability;
use Illuminate\Contracts\Config\Repository;

final class FeatureAvailability
{
    public function __construct(private Repository $config) {}

    public function available(string $feature, AccountContext $account, bool $hasDurableCredentials = false): bool
    {
        if ($this->config->get('features.'.$feature) !== true) {
            return false;
        }

        return match ($feature) {
            'scheduled_send', 'undo_send', 'snooze' => $this->config->get('features.background') === true
                && $this->config->get('webmail.credentials.persistent') === true && $hasDurableCredentials,
            'filters' => $account->capabilities->supports(Capability::Sieve),
            'vacation' => $account->capabilities->supports(Capability::Sieve) && $account->capabilities->supports(Capability::Vacation),
            'multi_account', 'oauth' => true,
            default => false,
        };
    }
}
