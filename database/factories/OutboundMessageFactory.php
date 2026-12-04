<?php

namespace Database\Factories;

use App\Domain\Delivery\DeliveryState;
use App\Models\MailAccount;
use App\Models\OutboundMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OutboundMessage> */
class OutboundMessageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'message_id' => '<'.fake()->uuid().'@example.test>', 'idempotency_key' => fake()->uuid(), 'snapshot' => ['subject' => 'Test message', 'text' => 'Test body'], 'state' => DeliveryState::Draft, 'revision' => 1];
    }
}
