<?php

namespace Tests\Feature\Mobile;

use App\Models\MobileGrant;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;

class MobileMaintenanceTest extends MobileTestCase
{
    public function test_configuration_provisions_fixed_public_clients_without_replacing_existing_keys(): void
    {
        $before = file_get_contents(Passport::keyPath('oauth-public.key'));
        $this->artisan('mobile:configure')->assertSuccessful();
        $this->artisan('mobile:configure')->assertSuccessful();
        $this->assertSame($before, file_get_contents(Passport::keyPath('oauth-public.key')));
        $this->assertSame(2, Client::count());
        $this->assertNull(Client::first()->secret);
        $this->assertSame(['authorization_code', 'refresh_token'], Client::first()->grant_types);
    }

    public function test_cleanup_wipes_abandoned_credentials_and_retains_active_refresh_replay_history(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $this->exchange($callback, $verifier);
        $active = MobileGrant::sole();
        $abandoned = MobileGrant::factory()->create(['authorized_at' => now()->subHour()]);

        $this->artisan('mobile:prune')->assertSuccessful();

        $this->assertNotNull($abandoned->fresh()->revoked_at);
        $this->assertNull($abandoned->fresh()->credential_secret);
        $this->assertNull($active->fresh()->revoked_at);
        $this->assertDatabaseCount('oauth_refresh_tokens', 1);
    }
}
