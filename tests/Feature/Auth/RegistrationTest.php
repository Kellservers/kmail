<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_screen_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_registration_cannot_create_or_authenticate_a_mailbox_user(): void
    {
        $this->post('/register', ['name' => 'Customer', 'email' => 'customer@example.test',
            'password' => 'password', 'password_confirmation' => 'password'])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
