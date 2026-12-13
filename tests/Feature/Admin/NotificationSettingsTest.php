<?php

namespace Tests\Feature\Admin;

use App\Application\Admin\NotificationSettings;
use App\Application\Mobile\FirebaseMessaging;
use App\Application\Mobile\PushRelay;
use App\Models\Administrator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['webmail.setup.environment_path' => Storage::disk('local')->path('.env')]);
        file_put_contents(config('webmail.setup.environment_path'), 'APP_NAME=Kmail'."\n".'UNCHANGED_SECRET=keep-me'."\n");
    }

    private function credential(): array
    {
        $private = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        openssl_pkey_export($private, $pem);

        return ['type' => 'service_account', 'project_id' => config('mobile.firebase_project_id'), 'client_email' => 'sender@kmail-mobile-2026.iam.gserviceaccount.com', 'private_key_id' => 'test-key', 'private_key' => $pem];
    }

    private function upload(array $credential): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('firebase-service-account.json', json_encode($credential));
    }

    public function test_only_installation_administrators_can_manage_notification_credentials(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $this->postJson('/admin/settings/notifications', ['enabled' => false, 'current_password' => 'password'])->assertUnauthorized();
        $this->assertSame("APP_NAME=Kmail\nUNCHANGED_SECRET=keep-me\n", file_get_contents(app(NotificationSettings::class)->path()));
    }

    public function test_admin_upload_is_saved_in_env_and_never_rendered_back_to_the_browser(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');
        $credential = $this->credential();
        $this->post('/admin/settings/notifications', ['enabled' => true, 'current_password' => 'administrator-password', 'firebase_credentials' => $this->upload($credential)])->assertRedirect(route('admin.settings.edit'));
        $path = app(NotificationSettings::class)->path();
        $environment = file_get_contents($path);
        $this->assertStringContainsString('PRIVATE KEY', $environment);
        $this->assertStringContainsString('UNCHANGED_SECRET=keep-me', $environment);
        $this->assertStringContainsString($credential['client_email'], $environment);
        $this->assertSame(0600, fileperms($path) & 0777);
        $this->assertSame($credential['private_key'], app(NotificationSettings::class)->saved()['credentials']['private_key']);
        $this->assertTrue(app(FirebaseMessaging::class)->directReady());
        $this->get('/admin/settings')->assertOk()->assertSee('Mobile notifications')->assertSee('Save notification settings')->assertDontSee($credential['private_key'])->assertDontSee($credential['client_email']);
    }

    public function test_wrong_password_public_app_config_and_wrong_project_are_rejected(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');
        $this->post('/admin/settings/notifications', ['enabled' => false, 'current_password' => 'wrong'])->assertSessionHasErrors('current_password')->assertSessionMissing('_old_input.current_password');
        $this->post('/admin/settings/notifications', ['enabled' => true, 'current_password' => 'administrator-password', 'firebase_credentials' => $this->upload(['project_info' => ['project_id' => 'kmail-mobile-2026']])])->assertSessionHasErrors('firebase_credentials')->assertSessionMissing('_old_input.firebase_credentials');
        $credential = $this->credential();
        $credential['project_id'] = 'another-project';
        $this->post('/admin/settings/notifications', ['enabled' => true, 'current_password' => 'administrator-password', 'firebase_credentials' => $this->upload($credential)])->assertSessionHasErrors('firebase_credentials');
        $this->assertSame("APP_NAME=Kmail\nUNCHANGED_SECRET=keep-me\n", file_get_contents(app(NotificationSettings::class)->path()));
    }

    public function test_disable_and_remove_do_not_fall_back_to_environment_or_relay_credentials(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');
        app(NotificationSettings::class)->save(true, $this->credential(), false);
        config(['services.firebase.push_enabled' => true, 'push-relay.client_url' => 'https://relay.example.test/api/push/v1', 'push-relay.client_token' => str_repeat('a', 64)]);
        $this->post('/admin/settings/notifications', ['enabled' => false, 'remove_credentials' => true, 'current_password' => 'administrator-password'])->assertRedirect(route('admin.settings.edit'));
        $this->assertNull(app(NotificationSettings::class)->saved()['credentials']);
        $this->assertFalse(app(FirebaseMessaging::class)->ready());
        $this->assertFalse(app(PushRelay::class)->configured());
        $this->post('/admin/settings/notifications', ['enabled' => true, 'current_password' => 'administrator-password'])->assertSessionHasErrors('firebase_credentials');
    }

    public function test_saved_admin_credential_is_used_for_sender_authentication(): void
    {
        app(NotificationSettings::class)->save(true, $this->credential(), false);
        config(['services.firebase.push_enabled' => false, 'services.firebase.credentials' => null]);
        Http::preventStrayRequests();
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'admin-configured-token']), 'https://fcm.googleapis.com/v1/projects/kmail-mobile-2026/messages:send' => Http::response(['name' => 'sent'])]);
        $this->assertTrue(app(FirebaseMessaging::class)->sendDirect(str_repeat('a', 22), ['installation_id' => 'installation', 'account_id' => 'account', 'message_id' => 'message']));
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'fcm.googleapis.com') && $request->hasHeader('Authorization', 'Bearer admin-configured-token'));
    }

    public function test_relay_setup_removes_sender_key_and_uses_server_credential_without_exposing_it(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');
        app(NotificationSettings::class)->save(true, $this->credential(), false);
        $token = str_repeat('relay-secret-', 5);
        $this->post('/admin/settings/notifications', ['mode' => 'relay', 'enabled' => true,
            'relay_url' => 'https://relay.example.test/api/push/v1', 'relay_token' => $token,
            'current_password' => 'administrator-password'])->assertRedirect(route('admin.settings.edit'));
        $this->assertNull(app(NotificationSettings::class)->saved()['credentials']);
        $this->assertStringNotContainsString('PRIVATE KEY', file_get_contents(app(NotificationSettings::class)->path()));
        $this->assertFalse(app(FirebaseMessaging::class)->directReady());
        $this->assertTrue(app(FirebaseMessaging::class)->ready());
        $this->get('/admin/settings')->assertOk()->assertSee('Shared Kmail relay')->assertDontSee($token);
        Http::preventStrayRequests();
        Http::fake(['https://relay.example.test/api/push/v1/registrations' => Http::response(['data' => ['registered' => true]]),
            'https://relay.example.test/api/push/v1/messages' => Http::response(['data' => ['delivered' => true]])]);
        app(PushRelay::class)->register(str_repeat('a', 22), 'account');
        $this->assertTrue(app(FirebaseMessaging::class)->send(str_repeat('a', 22), ['account_id' => 'account']));
        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer '.$token));
        Http::assertSentCount(2);
        $this->post('/admin/settings/notifications', ['mode' => 'relay', 'enabled' => false,
            'current_password' => 'administrator-password'])->assertRedirect(route('admin.settings.edit'));
        $this->assertFalse(app(FirebaseMessaging::class)->ready());
        $this->post('/admin/settings/notifications', ['mode' => 'relay', 'enabled' => true,
            'current_password' => 'administrator-password'])->assertRedirect(route('admin.settings.edit'));
        $this->assertTrue(app(PushRelay::class)->configured());
    }

    public function test_relay_setup_requires_https_and_credential_and_does_not_flash_secrets(): void
    {
        $this->actingAs(Administrator::factory()->create(), 'admin');
        $this->post('/admin/settings/notifications', ['mode' => 'relay', 'enabled' => true,
            'current_password' => 'administrator-password'])->assertSessionHasErrors(['relay_url', 'relay_token']);
        $this->post('/admin/settings/notifications', ['mode' => 'relay', 'enabled' => true,
            'relay_url' => 'http://relay.example.test/api/push/v1', 'relay_token' => str_repeat('a', 64),
            'current_password' => 'administrator-password'])->assertSessionHasErrors('relay_url')->assertSessionMissing('_old_input.relay_token');
        $this->post('/admin/settings/notifications', ['mode' => 'relay', 'enabled' => true,
            'relay_url' => 'https://relay.example.test/api/push/v1?secret=bad', 'relay_token' => str_repeat('a', 64),
            'current_password' => 'administrator-password'])->assertSessionHasErrors('relay_url');
        $this->assertFalse(app(PushRelay::class)->configured());
    }
}
