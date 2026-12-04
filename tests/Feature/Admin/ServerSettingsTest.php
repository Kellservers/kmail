<?php

namespace Tests\Feature\Admin;

use App\Application\Identity\ServerIdentity;
use App\Infrastructure\LoadDeploymentConfiguration;
use App\Models\Administrator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServerSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock'),
            'webmail.setup.deployment_path' => Storage::disk('local')->path('deployment.json')]);
        file_put_contents(config('webmail.setup.lock_path'), 'permanent installation lock');
    }

    private function settings(): array
    {
        return ['name' => 'My Kmail', 'preset' => 'custom', 'domains' => '', 'auth_method' => 'password',
            'imap_host' => 'imap.changed.test', 'imap_port' => 993, 'imap_encryption' => 'implicit_tls',
            'smtp_host' => 'smtp.changed.test', 'smtp_port' => 587, 'smtp_encryption' => 'starttls',
            'theme' => 'dark', 'max_attachment_bytes' => 10485760, 'current_password' => 'administrator-password'];
    }

    public function test_mailbox_users_cannot_open_or_modify_admin_settings(): void
    {
        $this->actingAs(User::factory()->create(), 'web');

        $this->get('/admin/settings')->assertRedirect(route('admin.login'));
        $this->postJson('/admin/settings', $this->settings())->assertUnauthorized();

        $this->assertFileDoesNotExist(config('webmail.setup.deployment_path'));
    }

    public function test_admin_login_uses_separate_credentials_and_does_not_authenticate_a_mailbox(): void
    {
        $admin = Administrator::factory()->create(['email' => 'operator@outside.test']);
        config(['mailservers.profiles.default.domains' => ['mailbox.test']]);

        $this->withHeader('X-Kmail-Form', 'true')->postJson('/admin/login', [
            'email' => $admin->email, 'password' => 'administrator-password',
        ])->assertOk()->assertJsonPath('redirect', route('admin.settings.edit'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
        $this->get('/admin/settings')->assertOk()->assertSee('Server settings')->assertSee('Save server settings')
            ->assertSee('action="'.route('admin.settings.update').'"', false);
        $this->get('/mail/inbox')->assertRedirect(route('mail.sign-in'));
    }

    public function test_local_mailbox_password_cannot_authenticate_as_an_admin(): void
    {
        $user = User::factory()->create();

        $this->postJson('/admin/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertGuest('admin');
    }

    public function test_admin_saves_validated_settings_and_they_override_old_environment_settings(): void
    {
        $admin = Administrator::factory()->create();
        config(['webmail.environment_overrides.WEBMAIL_IMAP_HOST' => 'old.environment.test',
            'webmail.environment_overrides.APP_NAME' => 'Old name']);

        $this->actingAs($admin, 'admin')->withHeader('X-Kmail-Form', 'true')->postJson('/admin/settings', [
            ...$this->settings(), 'allow_custom_hosts' => true, 'password' => 'must-not-be-persisted',
        ])->assertOk()->assertJsonPath('redirect', route('admin.settings.edit'));

        (new LoadDeploymentConfiguration)->handle(config());
        $this->assertSame('imap.changed.test', config('mailservers.profiles.default.imap.host'));
        $this->assertSame([], config('mailservers.profiles.default.domains'));
        $this->assertSame('My Kmail', config('app.name'));
        $saved = file_get_contents(config('webmail.setup.deployment_path'));
        $this->assertStringNotContainsString('administrator-password', $saved);
        $this->assertStringNotContainsString('must-not-be-persisted', $saved);
        $this->assertStringNotContainsString('allow_custom_hosts', $saved);
        $this->assertSame(0600, fileperms(config('webmail.setup.deployment_path')) & 0777);
        $this->assertSame('permanent installation lock', file_get_contents(config('webmail.setup.lock_path')));
    }

    public function test_wrong_confirmation_password_and_invalid_host_preserve_settings(): void
    {
        $admin = Administrator::factory()->create();

        $this->actingAs($admin, 'admin')->postJson('/admin/settings', [...$this->settings(), 'current_password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->postJson('/admin/settings', [...$this->settings(), 'imap_host' => 'https://unexpected.test/path'])
            ->assertUnprocessable()->assertJsonValidationErrors('imap_host');

        $this->assertFileDoesNotExist(config('webmail.setup.deployment_path'));
    }

    public function test_testing_submitted_settings_does_not_save_them(): void
    {
        $admin = Administrator::factory()->create();

        $this->actingAs($admin, 'admin')->from('/admin/settings')->post('/admin/settings', [...$this->settings(), 'intent' => 'test', 'imap_host' => '127.0.0.1', 'smtp_host' => '127.0.0.1', 'imap_port' => 1, 'smtp_port' => 1, 'password' => 'unrecognized-secret'])
            ->assertRedirect('/admin/settings')->assertSessionHas('connection_results.imap.dns', true)
            ->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.password');

        $this->assertFileDoesNotExist(config('webmail.setup.deployment_path'));
    }

    public function test_changed_settings_expire_mailbox_sessions_but_keep_admin_access(): void
    {
        $user = User::factory()->create();
        $oldPolicy = ServerIdentity::policyFingerprint();
        config(['mailservers.profiles.default.imap.host' => 'new-server.test']);

        $admin = Administrator::factory()->create();
        $this->actingAs($admin, 'admin');
        $this->actingAs($user, 'web')->withSession(['webmail.server_policy' => $oldPolicy, 'webmail.credentials.secret' => 'encrypted'])
            ->get('/mail/inbox')->assertRedirect(route('mail.sign-in'))->assertSessionMissing('webmail');

        $this->assertGuest('web');
        $this->get('/admin/settings')->assertOk();
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_admin_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/admin/login', ['email' => 'missing@test.invalid', 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->postJson('/admin/login', ['email' => 'missing@test.invalid', 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('email')->assertSee('Too many login attempts');
    }

    public function test_admin_can_repair_a_server_configuration_that_no_longer_works(): void
    {
        $admin = Administrator::factory()->create();
        config(['mailservers.profiles.default.imap.host' => '']);

        $this->get('/admin/login')->assertOk();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'administrator-password'])
            ->assertRedirect(route('admin.settings.edit'));
        $this->get('/admin/settings')->assertOk();
        $this->post('/admin/settings', $this->settings())->assertRedirect(route('admin.settings.edit'));

        $this->assertSame('imap.changed.test', config('mailservers.profiles.default.imap.host'));
    }

    public function test_admin_logout_preserves_a_separate_mailbox_login(): void
    {
        $user = User::factory()->create();
        $admin = Administrator::factory()->create();
        $this->actingAs($user, 'web')->actingAs($admin, 'admin');

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($user, 'web');
    }
}
