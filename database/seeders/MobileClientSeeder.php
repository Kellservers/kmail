<?php

namespace Database\Seeders;

use App\Application\Mobile\MobileInstallation;
use Illuminate\Database\Seeder;
use Laravel\Passport\Client;

class MobileClientSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('mobile.clients') as $platform => $definition) {
            Client::query()->updateOrCreate(['id' => $definition['id']], ['name' => $definition['name'], 'secret' => null, 'provider' => 'users', 'redirect_uris' => [app(MobileInstallation::class)->callback($platform)], 'grant_types' => ['authorization_code', 'refresh_token'], 'revoked' => false]);
        }
    }
}
