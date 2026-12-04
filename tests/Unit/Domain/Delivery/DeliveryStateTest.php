<?php

namespace Tests\Unit\Domain\Delivery;

use App\Domain\Delivery\DeliveryState;
use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DeliveryStateTest extends TestCase
{
    public function test_a_confirmed_temporary_rejection_can_be_queued_again(): void
    {
        $this->assertSame(DeliveryState::Queued, DeliveryState::Retryable->transitionTo(DeliveryState::Queued));
    }

    public static function irreversibleStates(): array
    {
        return ['uncertain' => [DeliveryState::Uncertain], 'accepted' => [DeliveryState::Accepted], 'complete' => [DeliveryState::Complete], 'sent copy pending' => [DeliveryState::SentCopyPending]];
    }

    #[DataProvider('irreversibleStates')]
    public function test_irreversible_states_cannot_be_resubmitted(DeliveryState $state): void
    {
        $this->expectException(DomainException::class);
        $state->transitionTo(DeliveryState::Queued);
    }

    public function test_submission_cannot_be_cancelled_after_claim(): void
    {
        $this->expectException(DomainException::class);
        DeliveryState::Submitting->transitionTo(DeliveryState::Cancelled);
    }
}
