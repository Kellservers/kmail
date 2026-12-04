<?php

namespace Tests\Feature\Installation;

use App\Models\Administrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdministratorProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installation.lock'),
            'webmail.setup.deployment_path' => Storage::disk('local')->path('deployment.json')]);
        $this->withSession(['installation.requirements' => true, 'installation.database' => true,
            'installation.deployment' => ['name' => 'Kmail', 'theme' => 'system', 'max_attachment_bytes' => 26214400,
                'default_profile' => 'default', 'profiles' => config('mailservers.profiles')]]);
    }

    private function administrator(): array
    {
        return ['confirm' => 1, 'admin_name' => 'Operator', 'admin_email' => 'operator@outside.test',
            'admin_password' => 'secure-admin-password', 'admin_password_confirmation' => 'secure-admin-password'];
    }

    public function test_browser_installation_creates_an_admin_without_creating_a_mailbox_identity(): void
    {
        $this->post('/install/finalize', $this->administrator())->assertOk()->assertSee('Open admin panel');

        $admin = Administrator::query()->sole();
        $this->assertTrue(Hash::check('secure-admin-password', $admin->password));
        $this->assertSame('operator@outside.test', $admin->email);
        $this->assertDatabaseCount('users', 0);
        $this->assertStringNotContainsString('secure-admin-password', file_get_contents(config('webmail.setup.deployment_path')));
        $this->assertFileExists(config('webmail.setup.lock_path'));
        $this->post('/install/finalize', [...$this->administrator(), 'admin_email' => 'replacement@outside.test'])->assertNotFound();
        $this->assertSame('operator@outside.test', $admin->fresh()->email);
    }

    public function test_missing_admin_credentials_cannot_complete_browser_setup(): void
    {
        $this->postJson('/install/finalize', ['confirm' => 1])->assertUnprocessable()
            ->assertJsonValidationErrors(['admin_name', 'admin_email', 'admin_password']);

        $this->assertDatabaseCount('administrators', 0);
        $this->assertFileDoesNotExist(config('webmail.setup.lock_path'));
    }

    public function test_invalid_admin_passwords_are_never_flashed_or_persisted(): void
    {
        $this->post('/install/finalize', [...$this->administrator(), 'admin_password_confirmation' => 'different-password'])
            ->assertSessionHasErrors('admin_password')->assertSessionMissing('_old_input.admin_password')
            ->assertSessionMissing('_old_input.admin_password_confirmation');

        $this->assertDatabaseCount('administrators', 0);
        $this->assertFileDoesNotExist(config('webmail.setup.lock_path'));
    }
}
