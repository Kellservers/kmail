<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailboxDomainLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_domain_list_allows_custom_domain_login_with_valid_credentials(): void
    {
        config(['mailservers.profiles.default.domains' => []]);
        $user = User::factory()->create(['email' => 'person@customer.test']);

        $this->acceptRemoteMailbox($user->email);

        $this->post('/mail/sign-in', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('mail.inbox'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_listed_domain_can_log_in_with_valid_credentials(): void
    {
        config(['mailservers.profiles.default.domains' => ['example.test', 'customer.test']]);
        $user = User::factory()->create(['email' => 'person@customer.test']);

        $this->acceptRemoteMailbox($user->email);

        $this->post('/mail/sign-in', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('mail.inbox'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_unlisted_domain_is_denied_even_with_correct_credentials(): void
    {
        config(['mailservers.profiles.default.domains' => ['example.test']]);
        $user = User::factory()->create(['email' => 'person@other.test']);

        $this->post('/mail/sign-in', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This email domain is not allowed on this server.']);

        $this->assertGuest();
    }

    public function test_subdomain_does_not_bypass_an_exact_domain_restriction(): void
    {
        config(['mailservers.profiles.default.domains' => ['example.test']]);
        $user = User::factory()->create(['email' => 'person@sub.example.test']);

        $this->post('/mail/sign-in', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_empty_domain_list_still_requires_a_valid_password(): void
    {
        $user = User::factory()->create(['email' => 'person@customer.test']);

        $this->rejectRemoteMailbox();

        $this->post('/mail/sign-in', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_cannot_bypass_the_domain_policy_by_signing_in_automatically(): void
    {
        config(['mailservers.profiles.default.domains' => ['example.test']]);

        $this->post('/register', ['name' => 'Customer', 'email' => 'person@other.test', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'person@other.test']);
    }
}
