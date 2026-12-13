<?php

namespace Tests\Feature\Mobile;

use App\Domain\Identity\AccountStatus;
use App\Models\MobileGrant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\Client;

class MobileOAuthTest extends MobileTestCase
{
    public function test_public_discovery_and_metadata_describe_the_compatible_installation(): void
    {
        $this->getJson('/.well-known/kmail-configuration')->assertOk()->assertJsonPath('product', 'kmail')->assertJsonPath('capabilities.mobile_oauth', true)->assertJsonPath('issuer', 'https://mail.example.test');
        $this->getJson('/.well-known/oauth-authorization-server')->assertOk()->assertJsonPath('code_challenge_methods_supported', ['S256'])->assertJsonPath('token_endpoint_auth_methods_supported', ['none']);
    }

    public function test_pkce_authorization_issues_mailbox_bound_tokens_and_rotates_refresh_tokens(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $this->assertSame(600, $tokens['expires_in']);
        $this->assertNotEmpty($tokens['refresh_token']);
        $grant = MobileGrant::sole();
        $this->assertSame($account->id, $grant->account_id);
        $this->assertSame('mailbox-secret', $grant->credential_secret);
        $this->assertStringNotContainsString('mailbox-secret', DB::table('mobile_grants')->value('credential_secret'));
        $this->assertNull($grant->credential_expires_at);
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$tokens['access_token']])->assertOk()->assertJsonPath('data.account.id', $account->id);
        $rotated = $this->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => config('mobile.clients.ios.id'), 'refresh_token' => $tokens['refresh_token']])->assertOk()->json();
        $this->assertNotSame($tokens['refresh_token'], $rotated['refresh_token']);
        $this->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => config('mobile.clients.ios.id'), 'refresh_token' => $tokens['refresh_token']])->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
        $this->assertNotNull($grant->fresh()->revoked_at);
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$rotated['access_token']])->assertUnauthorized();
    }

    public function test_wrong_pkce_verifier_does_not_consume_the_code_but_a_successful_exchange_does(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $this->postJson('/oauth/token', ['grant_type' => 'authorization_code', 'client_id' => config('mobile.clients.ios.id'), 'redirect_uri' => 'https://app.example.test/oauth/ios/callback', 'code' => $callback['code'], 'code_verifier' => Str::random(64)])->assertBadRequest();
        $this->exchange($callback, $verifier);
        $this->postJson('/oauth/token', ['grant_type' => 'authorization_code', 'client_id' => config('mobile.clients.ios.id'), 'redirect_uri' => 'https://app.example.test/oauth/ios/callback', 'code' => $callback['code'], 'code_verifier' => $verifier])->assertBadRequest();
    }

    public function test_denial_creates_no_persistent_device_or_credentials(): void
    {
        [$callback] = $this->authorizeMailbox(approved: false);
        $this->assertSame('access_denied', $callback['error']);
        $this->assertDatabaseCount('mobile_grants', 0);
    }

    public function test_plain_pkce_and_unregistered_redirects_are_rejected(): void
    {
        [$response] = $this->authorizeMailbox(['code_challenge_method' => 'plain']);
        $response->assertBadRequest();
        [$response] = $this->authorizeMailbox(['redirect_uri' => 'https://evil.example/callback']);
        $response->assertUnauthorized()->assertJsonPath('error', 'invalid_client');
        $this->assertDatabaseCount('mobile_grants', 0);
    }

    public function test_expired_authorization_code_cannot_be_exchanged(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        DB::table('oauth_auth_codes')->update(['expires_at' => now()->subMinute()]);
        $this->postJson('/oauth/token', ['grant_type' => 'authorization_code', 'client_id' => config('mobile.clients.ios.id'), 'redirect_uri' => 'https://app.example.test/oauth/ios/callback', 'code' => $callback['code'], 'code_verifier' => $verifier])->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
    }

    public function test_refresh_token_revocation_is_idempotent_and_revokes_access(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $data = ['client_id' => config('mobile.clients.ios.id'), 'token' => $tokens['refresh_token']];
        $this->postJson('/oauth/revoke', $data)->assertOk();
        $this->postJson('/oauth/revoke', $data)->assertOk();
        $this->postJson('/oauth/revoke', ['client_id' => config('mobile.clients.ios.id'), 'token' => 'unknown'])->assertOk();
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$tokens['access_token']])->assertUnauthorized();
        $this->assertNull(MobileGrant::sole()->credential_secret);
    }

    public function test_access_token_revocation_prevents_further_access(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $this->postJson('/oauth/revoke', ['client_id' => config('mobile.clients.ios.id'), 'token' => $tokens['access_token']])->assertOk();
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$tokens['access_token']])->assertUnauthorized()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('WWW-Authenticate', 'Bearer error="invalid_token"');
    }

    public function test_refresh_cannot_be_used_by_another_client_or_after_account_disconnection(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $this->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => config('mobile.clients.android.id'), 'refresh_token' => $tokens['refresh_token']])->assertBadRequest();
        $this->assertNull(MobileGrant::sole()->revoked_at);
        $account->update(['status' => AccountStatus::Disconnected]);
        $this->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => config('mobile.clients.ios.id'), 'refresh_token' => $tokens['refresh_token']])->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
    }

    public function test_callback_landing_page_is_limited_to_the_publisher_origin_and_never_echoes_codes(): void
    {
        $this->get('https://app.example.test/oauth/ios/callback?code=private-code&state=private-state')->assertOk()->assertSee('Return to Kmail')->assertDontSee('private-code')->assertDontSee('private-state')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->get('https://installation.example.test/oauth/ios/callback')->assertNotFound();
    }

    public function test_issuer_changes_invalidate_existing_tokens_and_refresh_grants(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        config(['app.url' => 'https://replacement.example.test']);
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$tokens['access_token']])->assertUnauthorized();
        $this->postJson('/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => config('mobile.clients.ios.id'), 'refresh_token' => $tokens['refresh_token']])->assertBadRequest();
    }

    public function test_stale_browser_credentials_require_sign_in_again_before_device_authorization(): void
    {
        [$response] = $this->authorizeMailbox(['state' => Str::random(64)]);
        $response->assertOk();
        $authorizationUrl = session('mobile.authorization.authorization_url');
        $this->withSession(['webmail.credentials' => []]);

        $this->get($authorizationUrl)->assertRedirect(route('mail.sign-in'));
        $this->assertGuest('web');
        $this->assertDatabaseCount('mobile_grants', 0);
    }

    public function test_mailbox_sign_in_returns_to_the_pending_canonical_authorization_request(): void
    {
        $url = 'https://mail.example.test/oauth/authorize?state='.Str::random(64);
        $this->get($url)->assertRedirect(route('mail.sign-in'));
        $this->acceptRemoteMailbox('mobile@example.test');

        $this->post('/mail/sign-in', ['email' => 'mobile@example.test', 'password' => 'mailbox-secret'])->assertRedirect($url);
    }

    public function test_insecure_issuer_and_missing_public_clients_are_not_advertised_as_ready(): void
    {
        Client::query()->delete();
        $this->getJson('/.well-known/kmail-configuration')->assertOk()->assertJsonPath('capabilities.mobile_oauth', false);
        $this->getJson('/.well-known/oauth-authorization-server')->assertServiceUnavailable();
        $this->postJson('/oauth/token', ['grant_type' => 'authorization_code'])->assertServiceUnavailable();
        config(['app.url' => 'http://mail.example.test']);
        $this->getJson('/.well-known/kmail-configuration')->assertServiceUnavailable();
    }
}
