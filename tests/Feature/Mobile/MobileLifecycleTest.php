<?php

namespace Tests\Feature\Mobile;

use App\Application\Accounts\ResolveAccount;
use App\Infrastructure\Credentials\MobileCredentialVault;
use App\Models\MobileGrant;
use App\Models\User;
use Illuminate\Http\Request;

class MobileLifecycleTest extends MobileTestCase
{
    public function test_mobile_credentials_and_api_access_survive_browser_logout_and_disabled_background_access(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $this->post('/mail/sign-out')->assertRedirect();
        config(['features.background' => false, 'webmail.credentials.persistent' => false]);
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$tokens['access_token']])->assertOk()->assertJsonPath('data.account.id', $account->id);
        $request = Request::create('/api/mobile/v1/me');
        $request->attributes->set('mobile_grant', MobileGrant::sole());
        $credential = (new MobileCredentialVault($request))->get(app(ResolveAccount::class)->handle($account->user, $account->id));
        $this->assertSame('mailbox-secret', $credential->reveal());
    }

    public function test_user_can_revoke_a_device_from_the_web_but_cannot_revoke_another_users_device(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $grant = MobileGrant::sole();
        $this->getJson('/mail/security/mobile-devices')->assertOk()->assertDontSee('mailbox-secret');
        $this->actingAs(User::factory()->create(), 'web');
        $this->deleteJson('/mail/security/mobile-devices/'.$grant->id)->assertNotFound();
        $this->actingAs($account->user, 'web');
        $this->deleteJson('/mail/security/mobile-devices/'.$grant->id)->assertOk()->assertJsonPath('data.revoked', true);
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$tokens['access_token']])->assertUnauthorized();
        $this->assertNull($grant->fresh()->credential_secret);
    }

    public function test_self_removal_revokes_only_the_current_device(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $other = MobileGrant::factory()->create(['account_id' => $account->id, 'user_id' => $account->user_id]);

        $this->deleteJson('/api/mobile/v1/devices/current', [], ['Authorization' => 'Bearer '.$tokens['access_token']])->assertOk()->assertJsonPath('data.revoked', true);
        $this->assertNull($other->fresh()->revoked_at);
        $this->assertSame('mailbox-secret', $other->fresh()->credential_secret);
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$tokens['access_token']])->assertUnauthorized();
    }
}
