<?php

namespace Tests\Feature\Installation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstallerTest extends TestCase
{
    private function setupInstaller(): void
    {
        Storage::fake('local');
        config([
            'webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock'),
            'webmail.setup.deployment_path' => Storage::disk('local')->path('deployment.json'),
        ]);

    }

    private function payload(): array
    {
        return ['name' => 'Kmail', 'domains' => 'example.test', 'imap_host' => 'imap.example.test', 'imap_port' => 993,
            'imap_encryption' => 'implicit_tls', 'smtp_host' => 'smtp.example.test', 'smtp_port' => 587,
            'smtp_encryption' => 'starttls', 'theme' => 'system', 'max_attachment_bytes' => 26214400];
    }

    public function test_fresh_installation_opens_the_welcome_screen_without_a_token(): void
    {
        $this->setupInstaller();

        $this->get('/install')->assertOk()->assertSee('Welcome to Kmail')
            ->assertSee('Your mail. Your server. Your workspace.')->assertSee('Set up your mail server')
            ->assertDontSee('Unlock installation')->assertDontSee('Setup token');
    }

    public function test_locked_installer_is_not_found(): void
    {
        $this->setupInstaller();
        file_put_contents(config('webmail.setup.lock_path'), '{}');

        $this->get('/install')->assertNotFound();
        $this->post('/install/configure', $this->payload())->assertNotFound();
    }

    public function test_configuration_can_be_entered_without_a_setup_token(): void
    {
        $this->setupInstaller();

        $this->post('/install/configure', $this->payload())->assertRedirect(route('install.show', ['step' => 5]))
            ->assertSessionHas('installation.deployment.profiles.default.imap.host', 'imap.example.test');
        $this->assertFileDoesNotExist(config('webmail.setup.deployment_path'));
    }

    public function test_installer_renders_all_setup_screens_without_an_admin_step(): void
    {
        $this->setupInstaller();
        $this->withSession(['installation.requirements' => true, 'installation.database' => true]);
        $this->post('/install/configure', $this->payload())->assertRedirect();

        foreach (range(1, 6) as $step) {
            $this->get('/install?step='.$step)->assertOk()->assertSee('Install Kmail')->assertDontSee('6. Admin');
        }
    }

    public function test_review_renders_administrator_fields_inside_the_finalization_form(): void
    {
        $this->setupInstaller();
        $this->withSession(['installation.requirements' => true, 'installation.database' => true]);
        $this->post('/install/configure', $this->payload())->assertRedirect();

        $response = $this->get('/install?step=6')->assertOk();

        $response->assertSee('name="admin_name"', false)
            ->assertSee('name="admin_email"', false)
            ->assertSee('name="admin_password"', false)
            ->assertSee('name="admin_password_confirmation"', false)
            ->assertDontSee("@include('install.partials.administrator')", false);
        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(4, $xpath->query('//form[@action="'.route('install.finalize').'"]//input[starts-with(@name, "admin_")]')->length);
    }

    public function test_configure_stores_only_validated_non_secret_deployment_fields(): void
    {
        $this->setupInstaller();

        $this->post('/install/configure', [...$this->payload(), 'admin_password' => 'unwanted'])
            ->assertRedirect(route('install.show', ['step' => 5]))->assertSessionMissing('installation.deployment.admin_password')
            ->assertSessionHas('installation.deployment.profiles.default.imap.encryption', 'implicit_tls');
    }

    public function test_plaintext_mail_connections_are_rejected(): void
    {
        $this->setupInstaller();

        $this->post('/install/configure', [...$this->payload(), 'imap_encryption' => 'none'])
            ->assertSessionHasErrors('imap_encryption');
    }

    public function test_a_hostname_url_is_rejected(): void
    {
        $this->setupInstaller();

        $this->post('/install/configure', [...$this->payload(), 'smtp_host' => 'https://mail.example.test/path'])
            ->assertSessionHasErrors('smtp_host');
    }

    public function test_failed_database_check_is_safe_and_retryable(): void
    {
        $this->setupInstaller();
        config(['database.default' => 'unavailable', 'database.connections.unavailable' => ['driver' => 'sqlite', 'database' => '/missing/kmail-test.sqlite']]);

        $this->post('/install/database', ['db_connection' => 'mysql', 'db_host' => '127.0.0.1', 'db_port' => 1, 'db_database' => 'missing', 'db_username' => 'test', 'db_password' => 'test-only'])->assertSessionHasErrors('installation');
        $this->assertFileDoesNotExist(config('webmail.setup.lock_path'));
    }

    public function test_finalization_requires_completed_checks(): void
    {
        $this->setupInstaller();

        $this->post('/install/finalize', ['confirm' => 1, 'admin_name' => 'Operator', 'admin_email' => 'admin@outside.test', 'admin_password' => 'secure-admin-password', 'admin_password_confirmation' => 'secure-admin-password'])->assertStatus(409);
    }

    public function test_setup_screen_works_before_database_sessions_and_cache_tables_exist(): void
    {
        $this->setupInstaller();
        config(['session.driver' => 'database', 'cache.default' => 'database',
            'database.default' => 'missing', 'database.connections.missing' => ['driver' => 'sqlite', 'database' => '/missing/kmail.sqlite']]);
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');

        $this->get('/install')->assertOk()->assertSee('Welcome to Kmail');
        $this->assertSame('database', config('session.driver'));
        $this->assertSame('database', config('cache.default'));
    }

    public function test_confirmed_installation_finishes_and_permanently_closes_setup_routes(): void
    {
        $this->setupInstaller();
        $this->withSession(['installation.requirements' => true, 'installation.database' => true]);
        $this->post('/install/configure', $this->payload())->assertRedirect();

        $this->post('/install/finalize', ['confirm' => 1, 'admin_name' => 'Operator', 'admin_email' => 'admin@outside.test', 'admin_password' => 'secure-admin-password', 'admin_password_confirmation' => 'secure-admin-password'])->assertOk()->assertSee('Kmail installation is complete.')->assertSessionMissing('installation');

        $this->assertFileExists(config('webmail.setup.lock_path'));
        $this->assertSame(0, DB::table('users')->count());
        $this->get('/install')->assertNotFound();
    }

    public function test_template_connection_button_saves_validated_settings_and_reports_connection_failures(): void
    {
        $this->setupInstaller();
        $payload = [...$this->payload(), 'imap_host' => 'localhost', 'imap_port' => 1, 'smtp_host' => 'localhost', 'smtp_port' => 1, 'intent' => 'test'];

        $this->post('/install/configure', $payload)
            ->assertRedirect(route('install.show', ['step' => 5]))
            ->assertSessionHas('installation.connections.imap.tcp', false)
            ->assertSessionHas('installation.connections.smtp.tcp', false);
    }

    public function test_mailbox_domains_can_be_omitted_or_left_blank(): void
    {
        $this->setupInstaller();
        $payload = $this->payload();
        unset($payload['domains']);

        $this->post('/install/configure', $payload)->assertRedirect()->assertSessionHas('installation.deployment.profiles.default.domains', []);
        $this->post('/install/configure', [...$payload, 'domains' => '   '])->assertRedirect()->assertSessionHas('installation.deployment.profiles.default.domains', []);
    }

    public function test_explicit_mailbox_domain_lists_are_normalized_and_invalid_domains_rejected(): void
    {
        $this->setupInstaller();

        $this->post('/install/configure', [...$this->payload(), 'domains' => 'Example.TEST, customer.test, example.test'])
            ->assertRedirect()->assertSessionHas('installation.deployment.profiles.default.domains', ['example.test', 'customer.test']);
        $this->post('/install/configure', [...$this->payload(), 'domains' => 'https://example.test'])
            ->assertSessionHasErrors('domains');
    }

    public function test_ajax_finalization_returns_an_accessible_completion_destination_and_locks_setup(): void
    {
        $this->setupInstaller();
        $this->withSession(['installation.requirements' => true, 'installation.database' => true]);
        $this->post('/install/configure', $this->payload())->assertRedirect();

        $this->withHeader('X-Kmail-Form', 'true')->postJson('/install/finalize', ['confirm' => 1, 'admin_name' => 'Operator', 'admin_email' => 'admin@outside.test', 'admin_password' => 'secure-admin-password', 'admin_password_confirmation' => 'secure-admin-password'])
            ->assertOk()->assertJsonPath('redirect', route('install.complete'))
            ->assertSessionMissing('installation');

        $this->assertFileExists(config('webmail.setup.lock_path'));
        $this->get('/install/complete')->assertOk()->assertSee('Kmail installation is complete.');
        $this->postJson('/install/configure', $this->payload())->assertNotFound();
    }
}
