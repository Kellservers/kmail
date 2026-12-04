<?php

namespace Tests\Feature;

use App\Application\Identity\ServerIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MailRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_sign_in_card_does_not_link_to_administration(): void
    {
        $this->get('/mail/sign-in')->assertOk()->assertSee('Sign in to your mailbox')
            ->assertSee('action="'.route('mail.sign-in').'"', false)
            ->assertDontSee('href="'.route('admin.login').'"', false)
            ->assertDontSee('Administrator login');
    }

    public function test_admin_sign_in_card_does_not_link_to_mail_sign_in(): void
    {
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installation.lock')]);
        file_put_contents(config('webmail.setup.lock_path'), 'installed');

        $this->get('/admin/login')->assertOk()->assertSee('Administrator sign in')
            ->assertSee('action="'.route('admin.login').'"', false)
            ->assertDontSee('href="'.route('mail.sign-in').'"', false)
            ->assertDontSee('Back to email login');
    }

    public function test_guest_inbox_requests_redirect_to_mail_sign_in_as_html(): void
    {
        $this->get('/mail/inbox')->assertRedirect('/mail/sign-in');
    }

    public function test_authenticated_mailbox_users_open_the_inbox_and_are_redirected_away_from_sign_in(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint()]);

        $this->get('/mail/inbox')->assertOk()->assertViewIs('mail.inbox')->assertSee($user->email);
        $this->get('/mail/sign-in')->assertRedirect('/mail/inbox');
        $this->get('/')->assertRedirect('/mail/inbox');
    }

    public function test_old_mailbox_routes_are_not_available(): void
    {
        $this->get('/dashboard')->assertNotFound();
        $this->get('/login')->assertNotFound();
        $this->post('/login')->assertNotFound();
        $this->post('/logout')->assertNotFound();
        $this->get('/webmail/accounts')->assertNotFound();
    }

    public function test_mail_account_api_keeps_json_errors_without_an_accept_header(): void
    {
        $this->get('/mail/accounts')->assertUnauthorized()
            ->assertJsonPath('errors.0.code', 'AUTHENTICATION_REQUIRED');
    }
}
