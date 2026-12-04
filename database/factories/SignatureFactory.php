<?php

namespace Database\Factories;

use App\Models\MailAccount;
use App\Models\Signature;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Signature> */
class SignatureFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'title' => 'Default signature', 'body_text' => 'Regards', 'is_default' => false];
    }
}
