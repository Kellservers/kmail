<?php

namespace Database\Factories;

use App\Models\MailFolder;
use App\Models\SyncState;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SyncState> */
class SyncStateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['folder_id' => MailFolder::factory(), 'account_id' => fn (array $attributes): string => MailFolder::findOrFail($attributes['folder_id'])->account_id, 'strategy' => 'poll', 'version' => 0];
    }
}
