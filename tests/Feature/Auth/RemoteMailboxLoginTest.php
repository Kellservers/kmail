<?php

namespace Tests\Feature\Auth;

use App\Application\Identity\ServerIdentity;
use App\Application\Mail\LiveMailbox;
use App\Contracts\Credentials\MailboxAuthenticator;
use App\Domain\Identity\Credential;
use App\Domain\Identity\VerifiedMailbox;
use App\Domain\Mail\MailCapabilities;
use App\Domain\Mail\ServerProfile;
use App\Exceptions\CredentialUnavailable;
use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemoteMailboxLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(LiveMailbox::class)->shouldReceive('quota')->andReturn(['supported' => false]);
    }

    public function test_remote_login_uses_only_the_configured_server_and_encrypts_session_credentials(): void
    {
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()
            ->withArgs(fn (ServerProfile $profile, string $login, Credential $credential): bool => $profile->imap->host === 'imap.example.test' && $login === 'person@custom.test' && $credential->reveal() === 'mailbox-password')
            ->andReturn(new VerifiedMailbox('default', 'person@custom.test', 'person@custom.test', new MailCapabilities));

        $response = $this->withHeader('X-Kmail-Form', 'true')->postJson('/mail/sign-in', [
            'email' => 'person@custom.test', 'password' => 'mailbox-password', 'host' => 'attacker.test',
            'profile' => 'unapproved', 'remember' => true,
        ])->assertOk()->assertJsonPath('redirect', route('mail.inbox'));

        $user = User::query()->sole();
        $account = $user->mailAccounts()->sole();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertGuest('admin');
        $this->assertSame(ServerIdentity::current(), $account->server_fingerprint);
        $this->assertFalse(password_verify('mailbox-password', $user->password));
        $response->assertSessionHas('webmail.credentials.'.$account->id, fn (string $cipher): bool => ! str_contains($cipher, 'mailbox-password'));
        $this->get('/mail/inbox')->assertOk()->assertSee('person@custom.test')->assertDontSee('Server settings');
    }

    public function test_a_local_password_never_bypasses_remote_mailbox_authentication(): void
    {
        $user = User::factory()->create();
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()->andThrow(new CredentialUnavailable);

        $this->postJson('/mail/sign-in', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertGuest();
        $this->assertSame(0, MailAccount::query()->count());
    }

    public function test_domain_restrictions_are_enforced_before_contacting_a_mail_server(): void
    {
        config(['mailservers.profiles.default.domains' => ['allowed.test']]);
        $this->mock(MailboxAuthenticator::class)->shouldNotReceive('authenticate');

        $this->postJson('/mail/sign-in', ['email' => 'person@other.test', 'password' => 'secret'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_new_server_login_cannot_reuse_the_old_servers_mail_account(): void
    {
        $user = User::factory()->create(['email' => 'person@custom.test']);
        $old = MailAccount::factory()->for($user)->create(['remote_login' => $user->email]);
        config(['mailservers.profiles.default.imap.host' => 'new-server.test']);
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()
            ->andReturn(new VerifiedMailbox('default', $user->email, $user->email, new MailCapabilities));

        $this->postJson('/mail/sign-in', ['email' => $user->email, 'password' => 'new-server-password'])->assertRedirect(route('mail.inbox'));

        $current = MailAccount::query()->where('server_fingerprint', ServerIdentity::current())->sole();
        $this->assertNotSame($old->id, $current->id);
        $this->assertFalse($user->can('view', $old));
        $this->assertNotSame($user->id, $current->user_id);
        $this->assertFalse($current->user->can('view', $old));
        $this->assertSame(1, $user->mailAccounts()->count());
        $this->assertSame(2, User::query()->where('email', $user->email)->count());
    }

    public function test_verified_login_upgrades_a_legacy_owner_without_duplicating_the_mail_account(): void
    {
        $user = User::factory()->create(['email' => 'legacy@example.test', 'mailbox_identity' => null]);
        $account = MailAccount::factory()->for($user)->create(['remote_login' => $user->email]);
        $this->acceptRemoteMailbox($user->email);

        $this->post('/mail/sign-in', ['email' => $user->email, 'password' => 'verified-mailbox-password'])
            ->assertRedirect(route('mail.inbox'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(ServerIdentity::mailbox($user->email), $user->fresh()->mailbox_identity);
        $this->assertSame($user->id, $account->fresh()->user_id);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('mail_accounts', 1);
    }

    public function test_verified_login_does_not_claim_a_legacy_profile_with_other_mailboxes(): void
    {
        $user = User::factory()->create(['email' => 'legacy@example.test', 'mailbox_identity' => null]);
        $account = MailAccount::factory()->for($user)->create(['remote_login' => $user->email]);
        MailAccount::factory()->for($user)->create(['remote_login' => 'another@example.test']);
        $this->acceptRemoteMailbox($user->email);

        $this->postJson('/mail/sign-in', ['email' => $user->email, 'password' => 'verified-mailbox-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertGuest();
        $this->assertNull($user->fresh()->mailbox_identity);
        $this->assertSame($user->id, $account->fresh()->user_id);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_failed_remote_login_never_claims_a_legacy_mailbox_profile(): void
    {
        $user = User::factory()->create(['email' => 'legacy@example.test', 'mailbox_identity' => null]);
        $account = MailAccount::factory()->for($user)->create(['remote_login' => $user->email]);
        $this->rejectRemoteMailbox();

        $this->postJson('/mail/sign-in', ['email' => $user->email, 'password' => 'incorrect-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertGuest();
        $this->assertNull($user->fresh()->mailbox_identity);
        $this->assertSame($user->id, $account->fresh()->user_id);
        $this->assertDatabaseCount('users', 1);
    }
}
