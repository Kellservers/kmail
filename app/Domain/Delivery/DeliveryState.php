<?php

namespace App\Domain\Delivery;

use DomainException;

enum DeliveryState: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Queued = 'queued';
    case Submitting = 'submitting';
    case Accepted = 'accepted';
    case Retryable = 'retryable';
    case Failed = 'failed';
    case Uncertain = 'uncertain';
    case Cancelled = 'cancelled';
    case SentCopyPending = 'sent_copy_pending';
    case Complete = 'complete';

    public function transitionTo(self $next): self
    {
        $allowed = match ($this) {
            self::Draft => [self::Scheduled, self::Queued, self::Cancelled],
            self::Scheduled => [self::Queued, self::Cancelled],
            self::Queued => [self::Submitting, self::Cancelled],
            self::Submitting => [self::Accepted, self::Retryable, self::Failed, self::Uncertain],
            self::Retryable => [self::Queued, self::Cancelled],
            self::Accepted => [self::SentCopyPending, self::Complete],
            self::SentCopyPending => [self::Complete],
            default => [],
        };

        if (! in_array($next, $allowed, true)) {
            throw new DomainException('This delivery state transition is not allowed.');
        }

        return $next;
    }
}
