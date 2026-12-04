<?php

namespace Database\Factories;

use App\Models\SecurityEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SecurityEvent> */
class SecurityEventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['event_type' => 'session.revoked', 'context' => [], 'expires_at' => now()->addDays(30)];
    }
}
