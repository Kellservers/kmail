<?php

namespace Tests\Feature\Installation;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstallationRedirectTest extends TestCase
{
    private function unconfigured(): void
    {
        Storage::fake('local');
        config([
            'mailservers.profiles' => [],
            'webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock'),
        ]);
    }

    public function test_opening_an_unconfigured_application_redirects_to_server_installation(): void
    {
        $this->unconfigured();

        $this->get('/')->assertRedirect(route('install.show'));
        $this->get('/install')->assertOk()->assertSee('Welcome to Kmail')->assertSee('Set up your mail server')->assertDontSee('Setup token');
    }

    public function test_login_cannot_bypass_configuration_redirect(): void
    {
        $this->unconfigured();

        $this->get('/mail/sign-in')->assertRedirect(route('install.show'));
        $this->post('/mail/sign-in', ['email' => 'user@example.test', 'password' => 'test-password'])
            ->assertStatus(303)->assertRedirect(route('install.show'));
    }

    public function test_redirect_happens_before_database_backed_sessions_are_started(): void
    {
        $this->unconfigured();
        config(['session.driver' => 'database', 'database.default' => 'missing',
            'database.connections.missing' => ['driver' => 'sqlite', 'database' => '/missing/kmail.sqlite']]);

        $this->get('/')->assertRedirect(route('install.show'));
    }

    public function test_missing_smtp_endpoint_requires_server_configuration(): void
    {
        config(['mailservers.profiles.default.smtp.host' => '']);

        $this->get('/')->assertRedirect(route('install.show'));
    }

    public function test_an_unrestricted_server_configuration_can_display_login(): void
    {
        config(['mailservers.profiles.default.domains' => []]);

        $this->get('/')->assertRedirect(route('mail.sign-in'));
        $this->get('/mail/sign-in')->assertOk()->assertSee('Sign in to your mailbox');
    }

    public function test_a_valid_server_configuration_displays_login_without_network_checks(): void
    {
        $this->get('/')->assertRedirect(route('mail.sign-in'));
        $this->get('/mail/sign-in')->assertOk()->assertSee('Sign in to your mailbox');
    }

    public function test_a_missing_configuration_does_not_reopen_a_completed_installer(): void
    {
        $this->unconfigured();
        file_put_contents(config('webmail.setup.lock_path'), '{}');

        $this->get('/')->assertRedirect(route('install.show'));
        $this->get('/install')->assertServiceUnavailable()->assertSee('Installation remains locked');
        $this->post('/install/configure', [])->assertNotFound();
    }

    public function test_configuration_requires_valid_fields_even_without_a_setup_token(): void
    {
        $this->unconfigured();

        $this->post('/install/configure', [])->assertSessionHasErrors(['imap_host', 'smtp_host']);
        $this->assertFileDoesNotExist(config('webmail.setup.lock_path'));
    }

    public function test_preconfigured_bundle_without_installation_lock_redirects_before_database_sessions(): void
    {
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('fresh.lock'),
            'session.driver' => 'database', 'database.default' => 'missing',
            'database.connections.missing' => ['driver' => 'sqlite', 'database' => '/missing/kmail.sqlite']]);

        $this->get('/')->assertRedirect(route('install.show'));
        $this->get('/mail/sign-in')->assertRedirect(route('install.show'));
        $this->get('/admin/login')->assertRedirect(route('install.show'));
        $this->getJson('/mail/accounts/unknown/messages')->assertServiceUnavailable()->assertJsonPath('redirect', route('install.show'));
        $this->get('/install')->assertOk()->assertSee('Welcome to Kmail');
    }

    public function test_removing_the_lock_forces_setup_even_when_mail_settings_are_valid(): void
    {
        $this->get('/mail/sign-in')->assertOk();
        unlink(config('webmail.setup.lock_path'));

        $this->get('/')->assertRedirect(route('install.show'));
        $this->get('/mail/sign-in')->assertRedirect(route('install.show'));
        $this->get('/mail/inbox')->assertRedirect(route('install.show'));
        $this->get('/admin/login')->assertRedirect(route('install.show'));
        $this->get('/design-system')->assertRedirect(route('install.show'));
        $this->post('/mail/sign-in', [])->assertStatus(303)->assertRedirect(route('install.show'));
        $this->getJson('/mail/accounts/unknown/messages')->assertServiceUnavailable()->assertJsonPath('redirect', route('install.show'));
        $this->get('/install')->assertOk()->assertSee('Welcome to Kmail');
    }
}
