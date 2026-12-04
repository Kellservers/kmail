<?php

namespace Database\Factories;

use App\Application\Identity\ServerIdentity;
use App\Domain\Identity\AccountStatus;
use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MailAccount> */
class MailAccountFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['server_fingerprint' => ServerIdentity::current(), 'user_id' => User::factory(), 'profile_key' => 'default', 'remote_login' => fake()->unique()->safeEmail(), 'display_address' => fn (array $attributes): string => $attributes['remote_login'], 'status' => AccountStatus::Connected, 'capabilities' => []];
    }
}
