<?php

namespace Database\Factories;

use App\Models\MailAccount;
use App\Models\MailIdentity;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MailIdentity> */
class MailIdentityFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'display_name' => fake()->name(), 'address' => fake()->safeEmail()];
    }
}
