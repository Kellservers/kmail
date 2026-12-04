<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_profile_editor_is_not_available_to_mailbox_users(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')->assertNotFound();
    }

    public function test_profile_updates_cannot_replace_the_mailbox_identity(): void
    {
        $user = User::factory()->create();
        $originalEmail = $user->email;

        $this->actingAs($user)->patch('/profile', ['name' => 'Changed', 'email' => 'another@example.test'])->assertNotFound();

        $this->assertSame($originalEmail, $user->fresh()->email);
    }

    public function test_profile_updates_preserve_the_existing_verification_status(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'Changed', 'email' => $user->email])->assertNotFound();

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_local_profile_delete_cannot_remove_the_mailbox_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertNotFound();

        $this->assertModelExists($user);
    }

    public function test_failed_profile_delete_preserves_the_mailbox_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/profile', ['password' => 'incorrect'])->assertNotFound();

        $this->assertModelExists($user);
    }
}
