<?php

namespace App\Domain\Mail;

use App\Domain\Delivery\DeliveryState;

final readonly class SubmissionResult
{
    /** @param list<string> $accepted @param list<string> $rejected */
    public function __construct(public DeliveryState $state, public array $accepted = [], public array $rejected = [])
    {
        if (! in_array($state, [DeliveryState::Accepted, DeliveryState::Retryable, DeliveryState::Failed, DeliveryState::Uncertain], true)) {
            throw new \InvalidArgumentException('Invalid SMTP submission outcome.');
        }
    }
}
