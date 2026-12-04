<?php

namespace Tests\Feature\Application\Delivery;

use App\Application\Accounts\ResolveAccount;
use App\Application\Delivery\TransitionDelivery;
use App\Domain\Delivery\DeliveryState;
use App\Models\MailAccount;
use App\Models\OutboundMessage;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

class TransitionDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_delivery_state_and_revision_atomically(): void
    {
        $message = OutboundMessage::factory()->create();
        $context = $this->app->make(ResolveAccount::class)->handle($message->account->user, $message->account->id);

        $this->app->make(TransitionDelivery::class)->handle($context, $message->id, 1, DeliveryState::Queued);

        $this->assertDatabaseHas('outbound_messages', ['id' => $message->id, 'state' => 'queued', 'revision' => 2]);
    }

    public function test_rejects_a_stale_revision_without_changing_delivery_state(): void
    {
        $message = OutboundMessage::factory()->create(['revision' => 2]);
        $context = $this->app->make(ResolveAccount::class)->handle($message->account->user, $message->account->id);

        try {
            $this->app->make(TransitionDelivery::class)->handle($context, $message->id, 1, DeliveryState::Queued);
            $this->fail('A stale revision was accepted.');
        } catch (ConflictHttpException) {
            $this->assertDatabaseHas('outbound_messages', ['id' => $message->id, 'state' => 'draft', 'revision' => 2]);
        }
    }

    public function test_cannot_resend_an_uncertain_delivery(): void
    {
        $message = OutboundMessage::factory()->create(['state' => DeliveryState::Uncertain]);
        $context = $this->app->make(ResolveAccount::class)->handle($message->account->user, $message->account->id);

        $this->expectException(DomainException::class);
        $this->app->make(TransitionDelivery::class)->handle($context, $message->id, 1, DeliveryState::Queued);
    }

    public function test_hides_delivery_records_of_another_account(): void
    {
        $message = OutboundMessage::factory()->create();
        $other = MailAccount::factory()->create();
        $context = $this->app->make(ResolveAccount::class)->handle($other->user, $other->id);

        $this->expectException(ModelNotFoundException::class);
        $this->app->make(TransitionDelivery::class)->handle($context, $message->id, 1, DeliveryState::Queued);
    }
}
