<?php

namespace Tests\Feature\Webmail;

use App\Application\Identity\ServerIdentity;
use App\Contracts\Credentials\CredentialVault;
use App\Domain\Identity\Credential;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Models\AccountCredential;
use App\Models\MailAccount;
use App\Models\MutationOperation;
use App\Models\OutboundMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ScheduledDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function mailbox(): MailAccount
    {
        config(['features.background' => true, 'webmail.credentials.persistent' => true]);
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock')]);
        Storage::disk('local')->put('installed.lock', 'installed');
        $account = MailAccount::factory()->create();
        $this->actingAs($account->user)->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint(), 'webmail.account_id' => $account->id]);

        return $account;
    }

    public function test_background_access_requires_consent_encrypts_credentials_and_can_be_revoked(): void
    {
        $account = $this->mailbox();
        $this->mock(CredentialVault::class)->shouldReceive('get')->once()->andReturn(new Credential('password', 'fixture-secret', new \DateTimeImmutable('+1 hour')));
        $url = '/mail/accounts/'.$account->id.'/background-access';
        $this->putJson($url, ['enabled' => true])->assertUnprocessable();
        $this->putJson($url, ['enabled' => true, 'confirmed' => true])->assertOk()->assertJsonPath('data.enabled', true)->assertDontSee('fixture-secret');
        $this->assertNotSame('fixture-secret', AccountCredential::query()->sole()->getRawOriginal('secret'));
        $this->putJson($url, ['enabled' => false])->assertOk()->assertJsonPath('data.enabled', false);
    }

    public function test_scheduling_is_idempotent_and_cancellation_restores_the_draft_without_sending(): void
    {
        $account = $this->mailbox();
        $credential = new AccountCredential(['kind' => 'password', 'secret' => 'fixture-secret', 'key_version' => 'app-key', 'expires_at' => now()->addDay()]);
        $credential->account_id = $account->id;
        $credential->save();
        Cache::put('kmail.scheduler.heartbeat', true, 90);
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test', 'text' => 'Queued'], 'revision' => 1]);
        $url = '/mail/accounts/'.$account->id.'/drafts/'.$draft->id.'/schedule';
        $payload = ['revision' => 1, 'idempotency_key' => (string) Str::uuid(), 'send_at' => now()->addMinute()->toIso8601String()];
        $id = $this->postJson($url, $payload)->assertOk()->json('data.id');
        $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertSame('scheduled', $draft->fresh()->status);
        $this->assertDatabaseCount('outbound_messages', 0);
        $this->patchJson('/mail/accounts/'.$account->id.'/scheduled/'.$id, ['cancel' => true])->assertOk();
        $this->assertSame('editing', $draft->fresh()->status);
        $this->travel(2)->minutes();
        $this->artisan('kmail:process-scheduled')->assertSuccessful();
        $this->assertDatabaseCount('outbound_messages', 0);
        $this->assertSame('cancelled', MutationOperation::query()->findOrFail($id)->state);
    }

    public function test_revoked_background_access_blocks_due_mail_without_smtp_submission(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test'], 'status' => 'scheduled', 'revision' => 1]);
        $operation = new MutationOperation(['kind' => 'scheduled_send', 'state' => 'pending', 'reconciliation' => ['draft_id' => $draft->id, 'revision' => 1, 'send_key' => (string) Str::uuid(), 'wake_at' => now()->subMinute()->toIso8601String()]]);
        $operation->account_id = $account->id;
        $operation->save();
        $this->artisan('kmail:process-scheduled')->assertSuccessful();
        $this->assertSame('failed', $operation->fresh()->state);
        $this->assertSame('editing', $draft->fresh()->status);
        $this->assertDatabaseCount('outbound_messages', 0);
    }

    public function test_sent_copy_recovery_never_submits_smtp_and_uncertain_delivery_cannot_retry(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test'], 'status' => 'sent', 'revision' => 1]);
        $outbound = new OutboundMessage(['message_id' => 'fixture@example.test', 'idempotency_key' => (string) Str::uuid(), 'state' => 'sent_copy_pending', 'accepted_at' => now(), 'snapshot' => ['mime' => 'Raw MIME', 'draft_revision' => 1]]);
        $outbound->account_id = $account->id;
        $outbound->draft_id = $draft->id;
        $outbound->save();
        $this->mock(DraftSmtpTransport::class)->shouldReceive('appendSent')->once()->andReturn(true)->shouldNotReceive('deliver');
        $url = '/mail/accounts/'.$account->id.'/deliveries/'.$outbound->id.'/recovery';
        $this->postJson($url, ['action' => 'sent-copy', 'confirmed' => true])->assertOk()->assertJsonPath('data.state', 'complete');
        $outbound->update(['state' => 'uncertain', 'accepted_at' => null]);
        $this->postJson($url, ['action' => 'retry', 'confirmed' => true, 'idempotency_key' => (string) Str::uuid()])->assertConflict();
        $this->assertSame('uncertain', $outbound->fresh()->state->value);
    }
}
