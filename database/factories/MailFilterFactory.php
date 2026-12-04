<?php

namespace Database\Factories;

use App\Models\MailAccount;
use App\Models\MailFilter;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MailFilter> */
class MailFilterFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'name' => 'Test filter', 'conditions' => [], 'actions' => [], 'enabled' => false];
    }
}
