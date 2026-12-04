<?php

namespace Database\Factories;

use App\Models\CachedMessage;
use App\Models\MessageReference;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CachedMessage> */
class CachedMessageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['message_reference_id' => MessageReference::factory(), 'subject' => 'Test message', 'flags' => [], 'cached_at' => now()];
    }
}
