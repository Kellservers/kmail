<?php

namespace Database\Factories;

use App\Models\Draft;
use App\Models\MailAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Draft> */
class DraftFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'revision' => 1, 'content' => ['subject' => 'Test draft', 'text' => 'Draft body'], 'status' => 'editing'];
    }
}
