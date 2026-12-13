<?php

namespace Database\Factories;

use App\Application\Identity\ServerIdentity;
use App\Models\MailAccount;
use App\Models\MobileGrant;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MobileGrant> */
class MobileGrantFactory extends Factory
{
    public function definition(): array
    {
        return ['account_id' => MailAccount::factory(), 'user_id' => fn (array $attributes): int => MailAccount::findOrFail($attributes['account_id'])->user_id, 'client_id' => config('mobile.clients.ios.id'), 'device_name' => 'Test phone', 'platform' => 'ios', 'scopes' => array_keys(config('mobile.scopes')), 'server_policy' => ServerIdentity::policyFingerprint(), 'issuer' => config('app.url'), 'credential_kind' => 'password', 'credential_secret' => 'mailbox-secret', 'key_version' => 'v1', 'authorized_at' => now()];
    }
}
