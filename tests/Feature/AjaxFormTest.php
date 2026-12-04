<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AjaxFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajax_login_authenticates_and_returns_the_destination_without_following_it(): void
    {
        $user = User::factory()->create();

        $this->acceptRemoteMailbox($user->email);

        $this->withHeader('X-Kmail-Form', 'true')->postJson('/mail/sign-in', [
            'email' => $user->email, 'password' => 'password',
        ])->assertOk()->assertJsonPath('redirect', route('mail.inbox'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_ajax_login_returns_validation_errors_and_remains_unauthenticated(): void
    {
        $user = User::factory()->create();

        $this->rejectRemoteMailbox();

        $this->withHeader('X-Kmail-Form', 'true')->postJson('/mail/sign-in', [
            'email' => $user->email, 'password' => 'incorrect',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_redirected_installation_errors_are_returned_inline_without_stale_flash_data(): void
    {
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock')]);
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.url' => 'http://localhost']);

        $this->withSession(['_token' => 'ajax-test-token'])->withHeader('X-Kmail-Form', 'true')
            ->postJson('/install/requirements', ['_token' => 'ajax-test-token'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.installation.0', 'Resolve the failed system checks before continuing.')
            ->assertSessionMissing('errors')->assertSessionMissing('_old_input');
    }

    public function test_ajax_password_updates_cannot_change_a_mailbox_users_identity(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withHeader('X-Kmail-Form', 'true')->postJson('/password', [
            '_method' => 'PUT', 'current_password' => 'incorrect',
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertNotFound();
    }

    public function test_ajax_logout_ends_the_session_and_returns_the_home_destination(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withHeader('X-Kmail-Form', 'true')->postJson('/mail/sign-out')
            ->assertOk()->assertJsonPath('redirect', route('mail.sign-in'));

        $this->assertGuest();
    }

    public function test_installation_completion_requires_the_installing_session(): void
    {
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock')]);
        file_put_contents(config('webmail.setup.lock_path'), '{}');

        $this->get('/install/complete')->assertNotFound();
        $this->withSession(['installation_completed' => true])->get('/install/complete')
            ->assertOk()->assertViewIs('install.complete');
        $this->get('/install')->assertNotFound();
    }
}
