<?php

namespace Database\Factories;

use App\Models\MailFolder;
use App\Models\MessageReference;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MessageReference> */
class MessageReferenceFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['folder_id' => MailFolder::factory(), 'account_id' => fn (array $attributes): string => MailFolder::findOrFail($attributes['folder_id'])->account_id, 'uidvalidity' => 1, 'uid' => fake()->unique()->numberBetween(1, 1000000), 'resolution_state' => 'resolved'];
    }
}
