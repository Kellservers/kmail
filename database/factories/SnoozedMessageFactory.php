<?php

namespace Database\Factories;

use App\Models\MessageReference;
use App\Models\SnoozedMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SnoozedMessage> */
class SnoozedMessageFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['message_reference_id' => MessageReference::factory(), 'account_id' => fn (array $attributes): string => MessageReference::findOrFail($attributes['message_reference_id'])->account_id, 'origin_folder_id' => fn (array $attributes): string => MessageReference::findOrFail($attributes['message_reference_id'])->folder_id, 'wake_at' => now()->addDay(), 'state' => 'pending'];
    }
}
