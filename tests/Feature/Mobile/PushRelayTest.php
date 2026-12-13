<?php

namespace Tests\Feature\Mobile;

use App\Application\Mobile\FirebaseMessaging;
use App\Application\Mobile\MobileInstallation;
use App\Application\Mobile\PushRelay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PushRelayTest extends TestCase
{
    use RefreshDatabase;

    private const INSTALLATION = '00000000-0000-4000-8000-000000000001';

    private const ACCOUNT = '00000000-0000-4000-8000-000000000002';

    private const MESSAGE = '00000000-0000-4000-8000-000000000003';

    private const OTHER = '00000000-0000-4000-8000-000000000004';

    private function enroll(string $id = self::INSTALLATION): array
    {
        config(['push-relay.host_enabled' => true, 'push-relay.project_id' => 'kmail-project', 'services.firebase.project_id' => 'kmail-project']);
        Cache::flush();
        $token = str_repeat('test-key-'.$id, 2);
        DB::table('push_relay_installations')->insert(['id' => $id, 'token_hash' => hash('sha256', $token), 'created_at' => now(), 'updated_at' => now()]);

        return ['Authorization' => 'Bearer '.$token, 'X-Kmail-Installation' => $id];
    }

    private function registration(string $fid = 'abcdefghijklmnopqrstuv'): array
    {
        return ['account_id' => self::ACCOUNT, 'fid' => $fid, 'project_id' => 'kmail-project'];
    }

    private function hint(): array
    {
        return ['fid' => 'abcdefghijklmnopqrstuv', 'data' => ['installation_id' => self::INSTALLATION, 'account_id' => self::ACCOUNT, 'message_id' => self::MESSAGE]];
    }

    public function test_registration_encrypts_fid_and_removal_prevents_further_delivery(): void
    {
        $headers = $this->enroll();
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('directReady')->andReturn(true);
        $sender->shouldNotReceive('sendDirect');

        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertOk()->assertJsonPath('data.registered', true)->assertDontSee('abcdefghijklmnopqrstuv');
        $record = DB::table('push_relay_registrations')->sole();
        $this->assertNotSame('abcdefghijklmnopqrstuv', $record->fid);
        $this->assertSame('abcdefghijklmnopqrstuv', Crypt::decryptString($record->fid));
        $this->deleteJson('/api/push/v1/registrations', $this->registration(), $headers)->assertOk();
        $this->assertDatabaseCount('push_relay_registrations', 0);
        $this->postJson('/api/push/v1/messages', $this->hint(), $headers)->assertOk()->assertJsonPath('data.delivered', false);
    }

    public function test_opaque_delivery_requires_enrollment_and_is_deduplicated(): void
    {
        $headers = $this->enroll();
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('directReady')->andReturn(true);
        $sender->shouldReceive('sendDirect')->once()->with('abcdefghijklmnopqrstuv', $this->hint()['data'])->andReturn(true);

        $this->postJson('/api/push/v1/messages', $this->hint(), $headers)->assertOk()->assertJsonPath('data.delivered', false);
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertOk();
        $this->postJson('/api/push/v1/messages', $this->hint(), $headers)->assertOk()->assertJsonPath('data.delivered', true);
        $this->postJson('/api/push/v1/messages', $this->hint(), $headers)->assertOk()->assertJsonPath('data.delivered', true);
        $invalid = $this->hint();
        $invalid['data']['subject'] = 'Private subject';
        $this->postJson('/api/push/v1/messages', $invalid, $headers)->assertUnprocessable();
    }

    public function test_wrong_credentials_and_cross_installation_hints_are_rejected(): void
    {
        $headers = $this->enroll();
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('directReady')->andReturn(true);
        $sender->shouldNotReceive('sendDirect');
        $otherHeaders = $this->enroll(self::OTHER);

        $this->putJson('/api/push/v1/registrations', $this->registration())->assertUnauthorized();
        $this->putJson('/api/push/v1/registrations', $this->registration(), array_replace($headers, ['Authorization' => 'Bearer invalid']))->assertUnauthorized();
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertOk();
        $this->postJson('/api/push/v1/messages', $this->hint(), $otherHeaders)->assertForbidden();
        $this->deleteJson('/api/push/v1/registrations', $this->registration(), $otherHeaders)->assertOk();
        $this->assertDatabaseCount('push_relay_registrations', 1);
        DB::table('push_relay_installations')->where('id', self::INSTALLATION)->update(['revoked_at' => now()]);
        $this->postJson('/api/push/v1/messages', $this->hint(), $headers)->assertUnauthorized();
        config(['push-relay.host_enabled' => false]);
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertServiceUnavailable();
    }

    public function test_registration_validation_quota_and_expiry_are_enforced(): void
    {
        $headers = $this->enroll();
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('directReady')->andReturn(true);
        $sender->shouldNotReceive('sendDirect');
        config(['push-relay.registration_limit' => 1]);

        $this->putJson('/api/push/v1/registrations', array_replace($this->registration(), ['fid' => 'invalid']), $headers)->assertUnprocessable();
        $this->putJson('/api/push/v1/registrations', array_replace($this->registration(), ['project_id' => 'wrong']), $headers)->assertUnprocessable();
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertOk();
        $this->putJson('/api/push/v1/registrations', $this->registration(str_repeat('b', 22)), $headers)->assertTooManyRequests();
        DB::table('push_relay_registrations')->update(['expires_at' => now()->subMinute()]);
        $this->postJson('/api/push/v1/messages', $this->hint(), $headers)->assertOk()->assertJsonPath('data.delivered', false);
        $this->putJson('/api/push/v1/registrations', $this->registration(str_repeat('b', 22)), $headers)->assertOk();
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertTooManyRequests();
    }

    public function test_relay_clients_send_only_to_the_configured_https_relay_without_firebase_secrets(): void
    {
        config(['push-relay.client_url' => 'https://relay.example.test/api/push/v1', 'push-relay.client_token' => str_repeat('a', 64), 'push-relay.project_id' => 'kmail-project', 'services.firebase.push_enabled' => false, 'services.firebase.credentials' => null]);
        Http::preventStrayRequests();
        Http::fake(['https://relay.example.test/api/push/v1/*' => Http::response(['data' => ['registered' => true, 'delivered' => true]])]);
        $installation = app(MobileInstallation::class)->id();

        $this->assertTrue(app(FirebaseMessaging::class)->ready());
        app(PushRelay::class)->register('abcdefghijklmnopqrstuv', self::ACCOUNT);
        $this->assertTrue(app(FirebaseMessaging::class)->send('abcdefghijklmnopqrstuv', ['installation_id' => $installation, 'account_id' => self::ACCOUNT, 'message_id' => self::MESSAGE]));
        Http::assertSent(fn ($request): bool => $request->method() === 'PUT' && $request->hasHeader('X-Kmail-Installation', $installation) && $request['account_id'] === self::ACCOUNT && $request['project_id'] === 'kmail-project');
        Http::assertSent(fn ($request): bool => $request->method() === 'POST' && array_keys($request['data']) === ['installation_id', 'account_id', 'message_id']);
        config(['push-relay.client_url' => 'http://relay.example.test']);
        $this->assertFalse(app(PushRelay::class)->configured());
    }

    public function test_installation_credentials_can_be_rotated_and_revoked(): void
    {
        $headers = $this->enroll();
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('directReady')->andReturn(true);
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertOk();
        $this->assertSame(0, Artisan::call('mobile:relay-installation', ['installation' => self::INSTALLATION]));
        preg_match('/KMAIL_PUSH_RELAY_TOKEN=([A-Za-z0-9]+)/', Artisan::output(), $match);
        $this->assertSame(hash('sha256', $match[1]), DB::table('push_relay_installations')->where('id', self::INSTALLATION)->value('token_hash'));
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertUnauthorized();
        $this->assertSame(0, Artisan::call('mobile:relay-installation', ['installation' => self::INSTALLATION, '--revoke' => true]));
        $this->assertDatabaseCount('push_relay_registrations', 0);
        $this->putJson('/api/push/v1/registrations', $this->registration(), array_replace($headers, ['Authorization' => 'Bearer '.$match[1]]))->assertUnauthorized();
    }

    public function test_each_device_has_a_delivery_limit_across_accounts(): void
    {
        $headers = $this->enroll();
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('directReady')->andReturn(true);
        $sender->shouldReceive('sendDirect')->times(12)->andReturn(true);
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertOk();
        for ($index = 1; $index <= 13; $index++) {
            $hint = $this->hint();
            $hint['data']['message_id'] = '00000000-0000-4000-8000-'.str_pad((string) $index, 12, '0', STR_PAD_LEFT);
            $response = $this->postJson('/api/push/v1/messages', $hint, $headers);
            if ($index <= 12) {
                $response->assertOk()->assertJsonPath('data.delivered', true);
            } else {
                $response->assertTooManyRequests();
            }
        }
        $registration = $this->registration();
        $registration['account_id'] = self::OTHER;
        $this->putJson('/api/push/v1/registrations', $registration, $headers)->assertOk();
        $hint = $this->hint();
        $hint['data']['account_id'] = self::OTHER;
        $this->postJson('/api/push/v1/messages', $hint, $headers)->assertTooManyRequests();
    }

    public function test_expired_firebase_registrations_are_removed_from_the_relay(): void
    {
        $headers = $this->enroll();
        $sender = $this->mock(FirebaseMessaging::class);
        $sender->shouldReceive('directReady')->andReturn(true);
        $sender->shouldReceive('sendDirect')->once()->andReturn(false);
        $this->putJson('/api/push/v1/registrations', $this->registration(), $headers)->assertOk();
        $this->postJson('/api/push/v1/messages', $this->hint(), $headers)->assertOk()->assertJsonPath('data.delivered', false);
        $this->assertDatabaseCount('push_relay_registrations', 0);
    }
}
