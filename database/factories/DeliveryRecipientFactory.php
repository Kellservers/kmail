<?php

namespace Database\Factories;

use App\Models\DeliveryRecipient;
use App\Models\OutboundMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DeliveryRecipient> */
class DeliveryRecipientFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['outbound_message_id' => OutboundMessage::factory(), 'address' => fake()->safeEmail(), 'state' => 'pending'];
    }
}
