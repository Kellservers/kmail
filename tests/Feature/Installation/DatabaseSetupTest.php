<?php

namespace Tests\Feature\Installation;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseSetupTest extends TestCase
{
    private function configure(): string
    {
        Storage::fake('local');
        $path = Storage::disk('local')->path('environment');
        file_put_contents($path, "APP_NAME=Kmail\nAPP_KEY=unchanged-test-key\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_DATABASE=kmail\nDB_USERNAME=root\nDB_PASSWORD=old-password\nUNRELATED=preserve-me\n");
        config([
            'webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock'),
            'webmail.setup.environment_path' => $path,
        ]);

        return $path;
    }

    private function sqliteSettings(): array
    {
        return ['db_connection' => 'sqlite', 'db_database' => ':memory:', 'db_host' => '127.0.0.1',
            'db_port' => 3306, 'db_username' => 'test-user', 'db_password' => 'test-only-password'];
    }

    public function test_step_three_loads_existing_settings_and_has_a_password_visibility_control(): void
    {
        $this->configure();
        config(['database.default' => 'mysql', 'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => 3306, 'database.connections.mysql.database' => 'kmail',
            'database.connections.mysql.username' => 'root', 'database.connections.mysql.password' => 'existing-test-password']);

        $this->withSession(['installation.requirements' => true])->get('/install?step=3')->assertOk()
            ->assertSee('name="db_connection"', false)->assertSee('value="127.0.0.1"', false)
            ->assertSee('value="3306"', false)->assertSee('value="kmail"', false)->assertSee('value="root"', false)
            ->assertSee('value="existing-test-password"', false)->assertSee('data-lucide="eye-off"', false)
            ->assertSee('Show database password')->assertSee('Test and continue')->assertSee('value="save"', false);
    }

    public function test_successful_database_test_saves_settings_and_preserves_existing_key_and_other_values(): void
    {
        $path = $this->configure();
        $settings = $this->sqliteSettings();
        $settings['db_password'] = ' spaces "quotes" $APP_KEY ${APP_NAME} \\ apostrophe\' ';

        $this->post('/install/database', $settings)->assertRedirect(route('install.show', ['step' => 4]))
            ->assertSessionHas('installation.database', true)->assertSessionHas('database_status', 'Database connection verified and saved.');

        $saved = Dotenv::parse(file_get_contents($path));
        $this->assertSame('sqlite', $saved['DB_CONNECTION']);
        $this->assertSame(':memory:', $saved['DB_DATABASE']);
        $this->assertSame($settings['db_password'], $saved['DB_PASSWORD']);
        $this->assertSame('unchanged-test-key', $saved['APP_KEY']);
        $this->assertSame('preserve-me', $saved['UNRELATED']);
        $this->assertSame('', $saved['DB_URL']);
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(0600, fileperms($path) & 0777);
    }

    public function test_failed_connection_does_not_save_or_allow_progress_and_does_not_flash_password(): void
    {
        $path = $this->configure();
        $original = file_get_contents($path);
        $settings = [...$this->sqliteSettings(), 'db_database' => '/missing/kmail-database.sqlite'];

        $this->withSession(['installation.database' => true])->post('/install/database', $settings)
            ->assertSessionHasErrors('installation')->assertSessionMissing('installation.database')
            ->assertSessionMissing('_old_input.db_password');

        $this->assertSame($original, file_get_contents($path));
    }

    public function test_invalid_port_clears_a_previous_pass_and_never_flashes_the_password(): void
    {
        $this->configure();
        $settings = [...$this->sqliteSettings(), 'db_connection' => 'mysql', 'db_port' => 65536];

        $this->withSession(['installation.database' => true])->post('/install/database', $settings)
            ->assertSessionHasErrors('db_port')->assertSessionMissing('installation.database')
            ->assertSessionMissing('_old_input.db_password');
    }

    public function test_newlines_in_database_settings_cannot_inject_environment_variables(): void
    {
        $path = $this->configure();
        $original = file_get_contents($path);

        $this->post('/install/database', [...$this->sqliteSettings(), 'db_password' => "secret\nAPP_DEBUG=true"])
            ->assertSessionHasErrors('db_password')->assertSessionMissing('_old_input.db_password');

        $this->assertSame($original, file_get_contents($path));
    }

    public function test_successful_connection_cannot_proceed_if_settings_cannot_be_saved(): void
    {
        $this->configure();
        config(['webmail.setup.environment_path' => '/missing/kmail-environment']);

        $this->post('/install/database', $this->sqliteSettings())->assertSessionHasErrors('installation')
            ->assertSessionMissing('installation.database');
    }

    public function test_installed_deployments_cannot_rewrite_database_settings(): void
    {
        $path = $this->configure();
        $original = file_get_contents($path);
        file_put_contents(config('webmail.setup.lock_path'), '{}');

        $this->post('/install/database', $this->sqliteSettings())->assertNotFound();

        $this->assertSame($original, file_get_contents($path));
    }

    public function test_save_persists_settings_without_testing_and_stays_on_step_three(): void
    {
        $path = $this->configure();
        $settings = [...$this->sqliteSettings(), 'db_database' => '/missing/unverified-database.sqlite', 'db_action' => 'save'];

        $this->withSession(['installation.database' => true])->post('/install/database', $settings)
            ->assertRedirect(route('install.show', ['step' => 3]))
            ->assertSessionHas('database_status', 'Database settings saved. Test the connection to continue.')
            ->assertSessionMissing('installation.database');

        $this->assertSame('/missing/unverified-database.sqlite', Dotenv::parse(file_get_contents($path))['DB_DATABASE']);
    }

    public function test_test_button_checks_connection_and_advances_after_success(): void
    {
        $this->configure();

        $this->post('/install/database', [...$this->sqliteSettings(), 'db_action' => 'test'])
            ->assertRedirect(route('install.show', ['step' => 4]))
            ->assertSessionHas('installation.database', true);
    }

    public function test_unknown_database_action_is_rejected_without_writing_settings(): void
    {
        $path = $this->configure();
        $original = file_get_contents($path);

        $this->post('/install/database', [...$this->sqliteSettings(), 'db_action' => 'skip'])
            ->assertSessionHasErrors('db_action')->assertSessionMissing('installation.database');

        $this->assertSame($original, file_get_contents($path));
    }
}
