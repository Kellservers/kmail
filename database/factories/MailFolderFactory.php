<?php

namespace Database\Factories;

use App\Models\MailAccount;
use App\Models\MailFolder;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MailFolder> */
class MailFolderFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'remote_path' => 'INBOX', 'uidvalidity' => 1, 'subscribed' => true];
    }
}
