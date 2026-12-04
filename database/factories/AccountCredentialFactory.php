<?php

namespace Database\Factories;

use App\Models\AccountCredential;
use App\Models\MailAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountCredential> */
class AccountCredentialFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'kind' => 'password', 'secret' => 'test-only-secret', 'key_version' => 'v1', 'expires_at' => now()->addHour()];
    }
}
