<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_email_verification_screen_is_not_available(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get('/verify-email')->assertNotFound();
    }

    public function test_verification_links_cannot_change_the_authenticated_mailbox_identity(): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/verify-email/'.$user->id.'/'.sha1($user->email))->assertNotFound();

        Event::assertNotDispatched(Verified::class);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_invalid_verification_hash_preserves_the_user(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/verify-email/'.$user->id.'/invalid-hash')->assertNotFound();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
