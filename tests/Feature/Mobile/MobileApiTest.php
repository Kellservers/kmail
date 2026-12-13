<?php

namespace Tests\Feature\Mobile;

use App\Application\Mail\LiveMailbox;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Models\MailAccount;
use App\Models\MobileGrant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MobileApiTest extends MobileTestCase
{
    public function test_browser_session_alone_and_invalid_bearer_tokens_cannot_access_mobile_api(): void
    {
        [$callback] = $this->authorizeMailbox();
        $this->getJson('/api/mobile/v1/me')->assertUnauthorized()->assertJsonPath('errors.0.code', 'INVALID_TOKEN');
        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer not-a-token'])->assertUnauthorized();
    }

    public function test_bearer_grants_are_bound_to_one_mailbox_even_when_user_owns_another(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $other = MailAccount::factory()->for($account->user)->create();
        $this->mock(LiveMailbox::class)->shouldReceive('listing')->once()->withArgs(fn ($context, $section, $page): bool => $context->accountId === $account->id && $section === 'inbox' && $page === 1)->andReturn(['messages' => [], 'page' => 1]);

        $this->getJson('/api/mobile/v1/accounts/'.$account->id.'/messages?section=inbox', $headers)->assertOk()->assertJsonPath('data.messages', []);
        $this->getJson('/api/mobile/v1/accounts/'.$other->id.'/messages?section=inbox', $headers)->assertNotFound();
        $this->getJson('/api/mobile/v1/accounts', $headers)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $account->id);
    }

    public function test_missing_scope_rejects_mailbox_changes_before_the_mail_service_runs(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        DB::table('oauth_access_tokens')->update(['scopes' => json_encode(['account:read'])]);
        MobileGrant::sole()->update(['scopes' => ['account:read']]);
        $this->mock(LiveMailbox::class)->shouldNotReceive('move');

        $this->postJson('/api/mobile/v1/accounts/'.$account->id.'/messages/message-id/move', ['destination' => 'trash'], ['Authorization' => 'Bearer '.$tokens['access_token']])->assertForbidden();
    }

    public function test_draft_endpoints_use_existing_revision_and_ownership_rules(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $base = '/api/mobile/v1/accounts/'.$account->id.'/drafts';

        $id = $this->postJson($base, ['revision' => 0, 'subject' => 'Mobile draft', 'text' => 'Hello'], $headers)->assertCreated()->json('data.id');
        $this->getJson($base.'/'.$id, $headers)->assertOk()->assertJsonPath('data.content.subject', 'Mobile draft');
        $this->putJson($base.'/'.$id, ['revision' => 1, 'subject' => 'Changed'], $headers)->assertOk()->assertJsonPath('data.revision', 2);
        $this->putJson($base.'/'.$id, ['revision' => 1, 'subject' => 'Stale overwrite'], $headers)->assertConflict();
        $this->deleteJson($base.'/'.$id, ['revision' => 2, 'confirmed' => true], $headers)->assertOk();
        $this->assertDatabaseHas('drafts', ['id' => $id, 'status' => 'discarded']);
    }

    public function test_api_validation_and_upstream_failures_have_safe_error_envelopes(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $base = '/api/mobile/v1/accounts/'.$account->id;
        $this->getJson($base.'/messages?section=invalid', $headers)->assertUnprocessable()->assertJsonPath('errors.0.code', 'VALIDATION_FAILED');
        $this->mock(LiveMailbox::class)->shouldReceive('folders')->once()->andThrow(new \RuntimeException('private-upstream-details'));
        $this->getJson($base.'/folders', $headers)->assertServiceUnavailable()->assertJsonPath('errors.0.retryable', true)->assertDontSee('private-upstream-details');
    }

    public function test_mail_server_policy_changes_invalidate_previously_issued_mobile_grants(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        config(['mailservers.profiles.default.imap.host' => 'replacement.example.test']);

        $this->getJson('/api/mobile/v1/me', ['Authorization' => 'Bearer '.$tokens['access_token']])->assertUnauthorized();
    }

    public function test_mobile_send_retries_with_the_same_key_do_not_duplicate_delivery(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test', 'subject' => 'Mobile send', 'text' => 'Hello'], 'revision' => 1]);
        $this->mock(DraftSmtpTransport::class)->shouldReceive('deliver')->once()->withArgs(fn ($context, $email): bool => $context->accountId === $account->id && $email->getSubject() === 'Mobile send')->andReturn(['state' => 'complete']);
        $data = ['revision' => 1, 'idempotency_key' => (string) Str::uuid()];
        $url = '/api/mobile/v1/accounts/'.$account->id.'/drafts/'.$draft->id.'/send';

        $this->postJson($url, $data, $headers)->assertOk()->assertJsonPath('data.state', 'complete');
        $this->postJson($url, $data, $headers)->assertOk()->assertJsonPath('data.state', 'complete');
        $this->assertDatabaseCount('outbound_messages', 1);
    }

    public function test_mobile_attachment_download_returns_private_bytes_and_rejects_cross_account_access(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $other = MailAccount::factory()->for($account->user)->create();
        $this->mock(LiveMailbox::class)->shouldReceive('attachment')->once()->withArgs(fn ($context, $message, $part): bool => $context->accountId === $account->id && $message === 'message-id' && $part === '2')->andReturn(['name' => 'invoice.txt', 'content' => 'Private attachment']);

        $this->get('/api/mobile/v1/accounts/'.$account->id.'/messages/message-id/parts/2', $headers)
            ->assertOk()->assertDownload('invoice.txt')->assertHeader('X-Content-Type-Options', 'nosniff')->assertStreamedContent('Private attachment');
        $this->getJson('/api/mobile/v1/accounts/'.$other->id.'/messages/message-id/parts/2', $headers)->assertNotFound();
        $this->getJson('/api/mobile/v1/accounts/'.$account->id.'/messages/message-id/parts/2')->assertUnauthorized();
    }

    public function test_mobile_labels_use_bearer_identity_without_a_browser_session(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        auth('web')->logout();
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $base = '/api/mobile/v1/accounts/'.$account->id;
        $other = MailAccount::factory()->for($account->user)->create();

        $id = $this->postJson($base.'/labels', ['title' => 'Follow up', 'color' => '#4f46e5'], $headers)->assertOk()->json('data.id');
        $this->getJson($base.'/labels', $headers)->assertOk()->assertJsonPath('data.0.title', 'Follow up');
        $this->assertDatabaseHas('labels', ['id' => $id, 'account_id' => $account->id, 'title' => 'Follow up']);
        $this->postJson($base.'/labels', ['title' => '', 'color' => 'invalid'], $headers)->assertUnprocessable();
        $this->getJson('/api/mobile/v1/accounts/'.$other->id.'/labels', $headers)->assertNotFound();
        $this->getJson($base.'/labels')->assertUnauthorized();
        DB::table('oauth_access_tokens')->update(['scopes' => json_encode(['account:read', 'mail:read'])]);
        MobileGrant::sole()->update(['scopes' => ['account:read', 'mail:read']]);
        $this->postJson($base.'/labels', ['title' => 'Denied', 'color' => '#4f46e5'], $headers)->assertForbidden();
        $this->assertDatabaseMissing('labels', ['title' => 'Denied']);
    }

    public function test_mobile_preferences_and_activity_stay_bound_to_the_granted_mailbox(): void
    {
        [$callback, $account, $verifier] = $this->authorizeMailbox();
        $tokens = $this->exchange($callback, $verifier);
        auth('web')->logout();
        $headers = ['Authorization' => 'Bearer '.$tokens['access_token']];
        $base = '/api/mobile/v1/accounts/'.$account->id;
        $other = MailAccount::factory()->for($account->user)->create();
        $values = ['timezone' => 'Africa/Lagos', 'page_size' => 50, 'keyboard' => false, 'html' => true];

        $this->putJson($base.'/preferences', $values, $headers)->assertOk()->assertJsonPath('data.page_size', 50);
        $this->getJson($base.'/preferences', $headers)->assertOk()->assertJsonPath('data.timezone', 'Africa/Lagos');
        $this->putJson($base.'/preferences', array_replace($values, ['page_size' => 999]), $headers)->assertUnprocessable();
        $this->getJson('/api/mobile/v1/accounts/'.$other->id.'/preferences', $headers)->assertNotFound();
        foreach (['snoozed', 'scheduled', 'outbox'] as $section) {
            $this->getJson($base.'/activity/'.$section, $headers)->assertOk()->assertJsonPath('data.messages', []);
        }
        $this->getJson($base.'/activity/invalid', $headers)->assertNotFound();
        $this->getJson($base.'/activity/scheduled')->assertUnauthorized();
    }
}
