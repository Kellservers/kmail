<?php

namespace Tests\Feature\Mobile;

use App\Application\Mail\LiveMailbox;
use App\Application\Mobile\FirebaseMessaging;
use App\Application\Mobile\MobileInstallation;
use App\Application\Mobile\MobileTokens;
use App\Models\MobileGrant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Mockery;

class MobilePushTest extends MobileTestCase
{
    public function test_device_registration_encrypts_fid_and_revocation_clears_it(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        config(['services.firebase.project_id' => 'kmail-project']);
        $this->mock(FirebaseMessaging::class)->shouldReceive('ready')->andReturn(true);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $fid = str_repeat('a', 22);

        $this->putJson('/api/mobile/v1/devices/current/push', ['fid' => $fid, 'platform' => 'ios', 'project_id' => 'kmail-project'], $headers)->assertOk()->assertJsonPath('data.registered', true);
        $this->assertNotSame($fid, DB::table('mobile_grants')->value('push_fid'));
        $grant = MobileGrant::sole();
        $this->assertSame($fid, $grant->push_fid);
        $this->getJson('/api/mobile/v1/devices/current/push', $headers)->assertOk()->assertJsonPath('data.project_id', 'kmail-project')->assertDontSee($fid);
        app(MobileTokens::class)->revoke($grant);
        $this->assertDatabaseHas('mobile_grants', ['id' => $grant->id, 'push_enabled' => false, 'push_fid' => null]);
        $this->getJson('/api/mobile/v1/devices/current/push', $headers)->assertUnauthorized();
    }

    public function test_registration_rejects_wrong_project_platform_and_invalid_fid_with_422(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        config(['services.firebase.project_id' => 'kmail-project']);
        $this->mock(FirebaseMessaging::class)->shouldReceive('ready')->andReturn(true);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $valid = ['fid' => str_repeat('a', 22), 'platform' => 'ios', 'project_id' => 'kmail-project'];

        foreach ([['fid' => 'bad'], ['project_id' => 'another-project'], ['platform' => 'android']] as $invalid) {
            $this->putJson('/api/mobile/v1/devices/current/push', array_replace($valid, $invalid), $headers)->assertUnprocessable();
        }
        $this->assertDatabaseHas('mobile_grants', ['account_id' => $account->id, 'push_fid' => null, 'push_enabled' => false]);
        $this->putJson('/api/mobile/v1/devices/current/push', $valid)->assertUnauthorized();
    }

    public function test_disabled_sender_and_missing_mail_scope_reject_registration(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('ready')->once()->andReturn(false);
        $sender->shouldReceive('ready')->once()->andReturn(true);
        config(['services.firebase.project_id' => 'kmail-project']);
        $valid = ['fid' => str_repeat('a', 22), 'platform' => 'ios', 'project_id' => 'kmail-project'];

        $this->putJson('/api/mobile/v1/devices/current/push', $valid, $headers)->assertServiceUnavailable();
        MobileGrant::sole()->update(['scopes' => ['account:read']]);
        $this->putJson('/api/mobile/v1/devices/current/push', $valid, $headers)->assertForbidden();
        $this->assertDatabaseHas('mobile_grants', ['account_id' => $account->id, 'push_fid' => null]);
    }

    public function test_polling_seeds_baseline_then_sends_only_an_opaque_hint_and_can_unregister(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $grant = MobileGrant::sole();
        $grant->update(['push_fid' => str_repeat('a', 22), 'push_fid_hash' => hash('sha256', str_repeat('a', 22)), 'push_enabled' => true]);
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('ready')->andReturn(true);
        $sender->shouldReceive('send')->once()->with(str_repeat('a', 22), ['installation_id' => app(MobileInstallation::class)->id(), 'account_id' => $account->id, 'message_id' => '00000000-0000-4000-8000-000000000001'])->andReturn(true);
        $mailbox = Mockery::mock(LiveMailbox::class);
        app()->bind(LiveMailbox::class, fn () => $mailbox);
        $mailbox->shouldReceive('pollStatus')->once()->withArgs(fn ($context, $uid, $validity): bool => $context->accountId === $account->id && $uid === 0 && $validity === 0)->andReturn(['uidnext' => 10, 'uidvalidity' => 1, 'unread' => 0, 'messages' => []]);
        $mailbox->shouldReceive('pollStatus')->once()->withArgs(fn ($context, $uid, $validity): bool => $uid === 10 && $validity === 1)->andReturn(['uidnext' => 11, 'uidvalidity' => 1, 'unread' => 1, 'messages' => [['id' => '00000000-0000-4000-8000-000000000001', 'subject' => 'Private subject', 'sender' => 'Private sender']]]);

        $this->artisan('mobile:notify')->assertSuccessful();
        $this->assertDatabaseHas('mobile_grants', ['id' => $grant->id, 'push_uidnext' => 10]);
        $this->artisan('mobile:notify')->assertSuccessful();
        $this->assertDatabaseHas('mobile_grants', ['id' => $grant->id, 'push_uidnext' => 11]);
        $this->deleteJson('/api/mobile/v1/devices/current/push', [], ['Authorization' => 'Bearer '.$tokens['access_token']])->assertOk()->assertJsonPath('data.registered', false);
        $this->assertDatabaseHas('mobile_grants', ['id' => $grant->id, 'push_enabled' => false, 'push_fid' => null]);
    }

    public function test_sender_uses_fid_and_generic_content_and_removes_expired_registrations(): void
    {
        $path = Passport::keyPath('kmail-fcm-test.json');
        File::put($path, json_encode(['project_id' => 'kmail-project', 'client_email' => 'push@kmail-project.iam.gserviceaccount.com', 'private_key_id' => 'test-key', 'private_key' => File::get(Passport::keyPath('oauth-private.key'))]));
        config(['services.firebase.project_id' => 'kmail-project', 'services.firebase.credentials' => $path, 'services.firebase.push_enabled' => true]);
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'google-access-token', 'expires_in' => 3600]),
            'https://fcm.googleapis.com/v1/projects/kmail-project/messages:send' => Http::response(['error' => ['details' => [['errorCode' => 'UNREGISTERED']]]], 404)]);

        $result = app(FirebaseMessaging::class)->send(str_repeat('a', 22), ['installation_id' => 'installation', 'account_id' => 'account', 'message_id' => 'message']);

        $this->assertFalse($result);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://fcm.googleapis.com/v1/projects/kmail-project/messages:send'
            && $request['message']['fid'] === str_repeat('a', 22) && $request['message']['notification'] === ['title' => 'Kmail', 'body' => 'New mail is available.']
            && $request['message']['data'] === ['installation_id' => 'installation', 'account_id' => 'account', 'message_id' => 'message']);
    }

    public function test_mobile_registration_and_revocation_use_the_shared_relay_without_local_firebase_credentials(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        config(['push-relay.client_url' => 'https://relay.example.test/api/push/v1', 'push-relay.client_token' => str_repeat('a', 64), 'push-relay.project_id' => 'kmail-project', 'services.firebase.push_enabled' => false, 'services.firebase.credentials' => null]);
        Http::preventStrayRequests();
        Http::fake(['https://relay.example.test/api/push/v1/registrations' => Http::response(['data' => ['registered' => true]])]);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $this->getJson('/api/mobile/v1/devices/current/push', $headers)->assertOk()->assertJsonPath('data.enabled', true)->assertJsonPath('data.project_id', 'kmail-project');
        $this->putJson('/api/mobile/v1/devices/current/push', ['fid' => str_repeat('a', 22), 'platform' => 'ios', 'project_id' => 'kmail-project'], $headers)->assertOk();
        Http::assertSent(fn ($request): bool => $request->method() === 'PUT' && $request['account_id'] === $account->id);
        $this->putJson('/api/mobile/v1/devices/current/push', ['fid' => str_repeat('b', 22), 'platform' => 'ios', 'project_id' => 'kmail-project'], $headers)->assertOk();
        Http::assertSent(fn ($request): bool => $request->method() === 'DELETE' && $request['fid'] === str_repeat('a', 22));
        app(MobileTokens::class)->revoke(MobileGrant::sole());
        Http::assertSent(fn ($request): bool => $request->method() === 'DELETE' && $request['account_id'] === $account->id && $request['fid'] === str_repeat('b', 22));
        $this->assertDatabaseHas('mobile_grants', ['account_id' => $account->id, 'push_enabled' => false, 'push_fid' => null]);
    }

    public function test_unavailable_relay_does_not_mark_the_device_registered(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        config(['push-relay.client_url' => 'https://relay.example.test/api/push/v1', 'push-relay.client_token' => str_repeat('a', 64), 'push-relay.project_id' => 'kmail-project', 'services.firebase.push_enabled' => false]);
        Http::preventStrayRequests();
        Http::fake(['https://relay.example.test/*' => Http::response([], 503)]);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $this->putJson('/api/mobile/v1/devices/current/push', ['fid' => str_repeat('a', 22), 'platform' => 'ios', 'project_id' => 'kmail-project'], $headers)->assertServiceUnavailable();
        $this->assertDatabaseHas('mobile_grants', ['account_id' => $account->id, 'push_enabled' => false, 'push_fid' => null]);
    }
}
