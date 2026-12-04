<?php

namespace Database\Factories;

use App\Models\Label;
use App\Models\MailAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Label> */
class LabelFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'title' => fake()->unique()->word(), 'color' => '#3525CD'];
    }
}
