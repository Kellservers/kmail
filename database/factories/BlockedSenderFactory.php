<?php

namespace Database\Factories;

use App\Models\BlockedSender;
use App\Models\MailAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BlockedSender> */
class BlockedSenderFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'kind' => 'address', 'normalized_value' => 'blocked@example.test'];
    }
}
