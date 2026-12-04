<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_password_reset_request_screen_is_not_available(): void
    {
        $this->get('/forgot-password')->assertNotFound();
    }

    public function test_local_password_reset_notifications_cannot_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertNotFound();

        Notification::assertNothingSent();
    }

    public function test_local_password_reset_token_screen_is_not_available(): void
    {
        $this->get('/reset-password/arbitrary-token')->assertNotFound();
    }

    public function test_reset_tokens_cannot_replace_a_mailbox_users_credentials(): void
    {
        $user = User::factory()->create();
        $original = $user->password;

        $this->post('/reset-password', ['token' => 'arbitrary-token', 'email' => $user->email,
            'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertNotFound();

        $this->assertSame($original, $user->fresh()->password);
        $this->assertGuest();
    }
}
