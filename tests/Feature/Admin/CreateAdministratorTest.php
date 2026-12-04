<?php

namespace Tests\Feature\Admin;

use App\Models\Administrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdministratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_create_an_admin_for_an_existing_installation(): void
    {
        $this->artisan('kmail:admin-create', ['email' => 'operator@example.test', '--name' => 'Operator'])
            ->expectsQuestion('Administrator password (at least 12 characters)', 'secure-admin-password')
            ->expectsQuestion('Confirm administrator password', 'secure-admin-password')
            ->expectsOutput('Administrator created. Sign in at /admin/login.')->assertSuccessful();

        $admin = Administrator::query()->sole();
        $this->assertTrue(Hash::check('secure-admin-password', $admin->password));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_operator_command_rejects_an_unconfirmed_password(): void
    {
        $this->artisan('kmail:admin-create', ['email' => 'operator@example.test', '--name' => 'Operator'])
            ->expectsQuestion('Administrator password (at least 12 characters)', 'secure-admin-password')
            ->expectsQuestion('Confirm administrator password', 'different-password')->assertFailed();

        $this->assertDatabaseCount('administrators', 0);
    }
}
