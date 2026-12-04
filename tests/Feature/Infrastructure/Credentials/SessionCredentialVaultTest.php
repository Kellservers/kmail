<?php

namespace Tests\Feature\Infrastructure\Credentials;

use App\Application\Accounts\ResolveAccount;
use App\Contracts\Credentials\CredentialVault;
use App\Domain\Identity\AccountStatus;
use App\Domain\Identity\Credential;
use App\Exceptions\CredentialUnavailable;
use App\Models\MailAccount;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionCredentialVaultTest extends TestCase
{
    use RefreshDatabase;

    public function test_encrypts_credentials_in_the_session_and_recovers_them_for_the_same_account(): void
    {
        $this->freezeTime();
        $account = MailAccount::factory()->create();
        $context = $this->app->make(ResolveAccount::class)->handle($account->user, $account->id);
        $vault = $this->app->make(CredentialVault::class);

        $vault->put($context, new Credential('password', 'mailbox-secret', new DateTimeImmutable('+1 hour')));

        $this->assertSame('mailbox-secret', $vault->get($context)->reveal());
        $this->assertStringNotContainsString('mailbox-secret', json_encode(session()->all()));
    }

    public function test_rejects_expired_credentials_and_removes_the_lease(): void
    {
        $this->freezeTime();
        config(['webmail.credentials.session_ttl_seconds' => 60]);
        $account = MailAccount::factory()->create();
        $context = $this->app->make(ResolveAccount::class)->handle($account->user, $account->id);
        $vault = $this->app->make(CredentialVault::class);
        $vault->put($context, new Credential('password', 'secret', new DateTimeImmutable('+1 hour')));
        $this->travel(61)->seconds();

        try {
            $vault->get($context);
            $this->fail('Expired credentials were returned.');
        } catch (CredentialUnavailable) {
            $this->assertFalse(session()->has('webmail.credentials.'.$account->id));
        }
    }

    public function test_rejects_credentials_copied_between_accounts(): void
    {
        $this->freezeTime();
        $first = MailAccount::factory()->create();
        $second = MailAccount::factory()->for($first->user)->create();
        $vault = $this->app->make(CredentialVault::class);
        $vault->put($this->app->make(ResolveAccount::class)->handle($first->user, $first->id), new Credential('password', 'secret', new DateTimeImmutable('+1 hour')));
        session()->put('webmail.credentials.'.$second->id, session()->get('webmail.credentials.'.$first->id));

        $this->expectException(CredentialUnavailable::class);
        $vault->get($this->app->make(ResolveAccount::class)->handle($second->user, $second->id));
    }

    public function test_disconnect_revokes_access_even_for_a_previously_authorized_context(): void
    {
        $this->freezeTime();
        $account = MailAccount::factory()->create();
        $context = $this->app->make(ResolveAccount::class)->handle($account->user, $account->id);
        $vault = $this->app->make(CredentialVault::class);
        $vault->put($context, new Credential('password', 'secret', new DateTimeImmutable('+1 hour')));
        $account->update(['status' => AccountStatus::Disconnected]);

        $this->expectException(CredentialUnavailable::class);
        $vault->get($context);
    }

    public function test_rejects_browser_side_cookie_session_storage(): void
    {
        config(['session.driver' => 'cookie']);
        $account = MailAccount::factory()->create();
        $vault = $this->app->make(CredentialVault::class);

        $this->expectException(CredentialUnavailable::class);
        $vault->put($this->app->make(ResolveAccount::class)->handle($account->user, $account->id), new Credential('password', 'secret', new DateTimeImmutable('+1 hour')));
    }

    public function test_revoked_credentials_cannot_be_recovered(): void
    {
        $this->freezeTime();
        $account = MailAccount::factory()->create();
        $context = $this->app->make(ResolveAccount::class)->handle($account->user, $account->id);
        $vault = $this->app->make(CredentialVault::class);
        $vault->put($context, new Credential('password', 'secret', new DateTimeImmutable('+1 hour')));
        $vault->revoke($context);

        $this->expectException(CredentialUnavailable::class);
        $vault->get($context);
    }

    public function test_secrets_cannot_be_serialized_into_a_job_payload(): void
    {
        $credential = new Credential('password', 'secret', new DateTimeImmutable('+1 hour'));

        $this->expectException(\LogicException::class);
        serialize($credential);
    }
}
