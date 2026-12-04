<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_password_confirmation_screen_is_not_available(): void
    {
        $this->actingAs(User::factory()->create())->get('/confirm-password')->assertNotFound();
    }

    public function test_local_password_cannot_grant_additional_mailbox_privileges(): void
    {
        $this->actingAs(User::factory()->create())->post('/confirm-password', ['password' => 'password'])
            ->assertNotFound()->assertSessionMissing('auth.password_confirmed_at');
    }

    public function test_incorrect_local_password_cannot_grant_additional_mailbox_privileges(): void
    {
        $this->actingAs(User::factory()->create())->post('/confirm-password', ['password' => 'wrong'])
            ->assertNotFound()->assertSessionMissing('auth.password_confirmed_at');
    }
}
