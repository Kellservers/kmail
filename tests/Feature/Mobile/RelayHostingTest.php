<?php

namespace Tests\Feature\Mobile;

use App\Application\Mobile\FirebaseMessaging;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RelayHostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_and_diagnostics_report_missing_configuration_without_revealing_secrets(): void
    {
        config(['push-relay.host_enabled' => true, 'push-relay.project_id' => 'test-project', 'services.firebase.project_id' => 'test-project', 'services.firebase.push_enabled' => false, 'services.firebase.credentials' => '/private/secret-key.json']);
        $this->getJson('/api/push/v1/health')->assertServiceUnavailable()->assertJsonPath('ready', false)->assertJsonPath('database_ready', true)->assertDontSee('secret-key.json');
        $this->artisan('mobile:relay-status')->assertFailed();
        config(['services.firebase.push_enabled' => true, 'services.firebase.workload_identity' => true]);
        $this->getJson('/api/push/v1/health')->assertOk()->assertJsonPath('ready', true)->assertHeader('Cache-Control', 'no-store, private');
        $this->artisan('mobile:relay-status')->assertSuccessful();
        config(['services.firebase.project_id' => 'wrong-project']);
        $this->getJson('/api/push/v1/health')->assertServiceUnavailable()->assertJsonPath('ready', false);
        $this->artisan('mobile:relay-status')->assertFailed();
    }

    public function test_google_runtime_identity_sends_without_a_downloaded_private_key_and_refreshes_expiring_tokens(): void
    {
        config(['services.firebase.push_enabled' => true, 'services.firebase.project_id' => 'test-project', 'services.firebase.workload_identity' => true, 'services.firebase.credentials' => null]);
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake([
            'http://metadata.google.internal/computeMetadata/v1/instance/service-accounts/default/token' => Http::response(['access_token' => 'runtime-token', 'expires_in' => 120]),
            'https://fcm.googleapis.com/v1/projects/test-project/messages:send' => Http::response(['name' => 'projects/test-project/messages/1']),
        ]);
        $sender = app(FirebaseMessaging::class);
        $this->assertTrue($sender->directReady());
        $data = ['installation_id' => 'installation', 'account_id' => 'account', 'message_id' => 'message'];
        $this->assertTrue($sender->sendDirect(str_repeat('a', 22), $data));
        $this->assertTrue($sender->sendDirect(str_repeat('a', 22), $data));
        Http::assertSentCount(3);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'metadata.google.internal') && $request->hasHeader('Metadata-Flavor', 'Google'));
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'fcm.googleapis.com') && $request->hasHeader('Authorization', 'Bearer runtime-token'));
        $this->travel(61)->seconds();
        $this->assertTrue($sender->sendDirect(str_repeat('a', 22), $data));
        Http::assertSentCount(5);
    }

    public function test_public_firebase_app_configuration_is_not_accepted_as_sender_credentials(): void
    {
        $file = tmpfile();
        try {
            fwrite($file, json_encode(['project_id' => 'test-project', 'apiKey' => 'public-app-key']));
            config(['services.firebase.push_enabled' => true, 'services.firebase.project_id' => 'test-project', 'services.firebase.credentials' => stream_get_meta_data($file)['uri'], 'services.firebase.workload_identity' => false]);
            $this->assertFalse(app(FirebaseMessaging::class)->directReady());
        } finally {
            fclose($file);
        }
    }
}
