<?php

namespace Database\Factories;

use App\Models\MailAccount;
use App\Models\MutationOperation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MutationOperation> */
class MutationOperationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'kind' => 'move', 'state' => 'pending', 'revision' => 1];
    }
}
