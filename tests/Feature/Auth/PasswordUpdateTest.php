<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_password_updates_are_not_available_to_mailbox_users(): void
    {
        $user = User::factory()->create();
        $original = $user->password;

        $this->actingAs($user)->put('/password', ['current_password' => 'password',
            'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertNotFound();

        $this->assertSame($original, $user->fresh()->password);
    }

    public function test_password_updates_with_incorrect_confirmation_preserve_the_user(): void
    {
        $user = User::factory()->create();
        $original = $user->password;

        $this->actingAs($user)->put('/password', ['current_password' => 'incorrect',
            'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertNotFound();

        $this->assertSame($original, $user->fresh()->password);
    }
}
