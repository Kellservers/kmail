<?php

namespace Database\Factories;

use App\Models\MailTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MailTemplate> */
class MailTemplateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'title' => 'Test template', 'subject' => 'Test subject', 'body_text' => 'Template body'];
    }
}
