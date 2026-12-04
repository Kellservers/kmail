<?php

namespace Tests\Feature\Installation;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MailPresetsTest extends TestCase
{
    private function configure(): void
    {
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock')]);
    }

    private function payload(): array
    {
        return ['name' => 'Kmail', 'domains' => 'example.test', 'imap_host' => 'imap.example.test', 'imap_port' => 993,
            'imap_encryption' => 'implicit_tls', 'smtp_host' => 'smtp.example.test', 'smtp_port' => 587,
            'smtp_encryption' => 'starttls', 'theme' => 'system', 'max_attachment_bytes' => 26214400];
    }

    public function test_step_four_enables_each_preset_and_binds_the_editable_server_fields(): void
    {
        $this->configure();

        $response = $this->withSession(['installation.requirements' => true, 'installation.database' => true])->get('/install?step=4')->assertOk();

        foreach (['dovecot', 'directadmin', 'cpanel', 'gmail', 'microsoft365', 'zoho', 'custom'] as $preset) {
            $response->assertSee('data-preset="'.$preset.'"', false);
        }
        $response->assertSee('x-model="imap_host"', false)->assertSee('x-model="smtp_host"', false)
            ->assertSee('name="auth_method"', false)->assertDontSee('Not available in this implementation phase');
    }

    public static function presets(): array
    {
        return [['dovecot', 'password'], ['directadmin', 'password'], ['cpanel', 'password'], ['gmail', 'password'], ['microsoft365', 'oauth2'], ['zoho', 'password'], ['custom', 'password']];
    }

    #[DataProvider('presets')]
    public function test_selected_preset_and_authentication_mode_survive_configuration_save(string $preset, string $auth): void
    {
        $this->configure();

        $this->post('/install/configure', [...$this->payload(), 'preset' => $preset, 'auth_method' => $auth])
            ->assertRedirect(route('install.show', ['step' => 5]))
            ->assertSessionHas('installation.deployment.mail_preset', $preset)
            ->assertSessionHas('installation.deployment.profiles.default.auth_modes', [$auth]);
    }

    public function test_microsoft_preset_cannot_silently_downgrade_to_password_authentication(): void
    {
        $this->configure();

        $this->post('/install/configure', [...$this->payload(), 'preset' => 'microsoft365', 'auth_method' => 'password'])
            ->assertSessionHasErrors('auth_method')->assertSessionMissing('installation.deployment');
    }

    public function test_unknown_preset_is_rejected_before_saving_configuration(): void
    {
        $this->configure();

        $this->post('/install/configure', [...$this->payload(), 'preset' => 'unknown'])
            ->assertSessionHasErrors('preset')->assertSessionMissing('installation.deployment');
    }

    public function test_selected_preset_remains_selected_when_returning_to_step_four(): void
    {
        $this->configure();
        $this->withSession(['installation.requirements' => true, 'installation.database' => true]);
        $this->post('/install/configure', [...$this->payload(), 'preset' => 'microsoft365', 'auth_method' => 'oauth2'])->assertRedirect();

        $this->get('/install?step=4')->assertOk()->assertSee('value="microsoft365"', false)
            ->assertSee('value="oauth2" selected', false);
    }
}
