<?php

namespace Tests\Feature\Webmail;

use App\Application\Identity\ServerIdentity;
use App\Application\Mail\AttachmentScanner;
use App\Application\Mail\LiveMailbox;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Models\MailAccount;
use App\Models\MailIdentity;
use App\Models\UserPreference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class ExtendedMailboxTest extends TestCase
{
    use RefreshDatabase;

    private function mailbox(): MailAccount
    {
        Storage::fake('local');
        Storage::fake('webmail');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock')]);
        Storage::disk('local')->put('installed.lock', 'installed');
        $account = MailAccount::factory()->create();
        $this->actingAs($account->user)->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint(), 'webmail.account_id' => $account->id]);

        return $account;
    }

    public function test_notification_acknowledgment_and_preferences_preserve_each_other(): void
    {
        $account = $this->mailbox();
        $id = (string) Str::uuid();
        $this->mock(LiveMailbox::class)->shouldReceive('pollStatus')->once()->andReturn(['uidvalidity' => 1, 'uidnext' => 2, 'unread' => 1, 'messages' => [['id' => $id, 'subject' => 'New message', 'sender' => 'Sender']]]);
        $base = '/mail/accounts/'.$account->id;
        $this->postJson($base.'/notifications/poll')->assertOk()->assertJsonPath('data.notifications.0.acknowledged', false);
        $this->postJson($base.'/notifications/acknowledge', ['ids' => [$id]])->assertOk();
        $this->postJson($base.'/notifications/acknowledge', ['ids' => [(string) Str::uuid()]])->assertUnprocessable();
        $this->putJson($base.'/preferences', ['timezone' => 'UTC', 'page_size' => 25, 'keyboard' => false, 'html' => false])->assertOk();
        $this->assertTrue(UserPreference::query()->sole()->preferences['mailboxes'][$account->id]['notifications']['items'][0]['acknowledged']);
    }

    public function test_server_selections_are_private_and_replaying_a_batch_does_not_repeat_mutations(): void
    {
        $account = $this->mailbox();
        $id = (string) Str::uuid();
        $mailbox = $this->mock(LiveMailbox::class);
        $mailbox->shouldReceive('selection')->once()->andReturn(['ids' => [$id], 'total' => 1]);
        $mailbox->shouldReceive('markRead')->once()->andReturn(['id' => $id, 'unread' => false]);
        $base = '/mail/accounts/'.$account->id;
        $token = $this->postJson($base.'/selections', ['section' => 'inbox'])->assertOk()->json('data.token');
        $payload = ['offset' => 0, 'action' => 'read'];
        $this->postJson($base.'/selections/'.$token.'/batch', $payload)->assertOk()->assertJsonPath('data.results.0.success', true);
        $this->postJson($base.'/selections/'.$token.'/batch', $payload)->assertOk()->assertJsonPath('data.done', true);
        $foreign = MailAccount::factory()->create();
        $this->postJson('/mail/accounts/'.$foreign->id.'/selections/'.$token.'/batch', $payload)->assertNotFound();
    }

    public function test_templates_are_sanitized_and_private_to_the_mailbox(): void
    {
        $account = $this->mailbox();
        $base = '/mail/accounts/'.$account->id.'/templates';
        $response = $this->postJson($base, ['title' => 'Greeting', 'html' => '<p><strong>Hello</strong><script>bad()</script></p>'])->assertOk();
        $id = $response->json('data.id');
        $this->assertStringContainsString('<strong>Hello</strong>', $response->json('data.html'));
        $this->assertStringNotContainsString('script', $response->json('data.html'));
        $this->getJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/templates/'.$id)->assertNotFound();
        $this->deleteJson($base.'/'.$id, ['confirmed' => true])->assertOk();
    }

    public function test_sending_names_cannot_change_the_authenticated_sender_address(): void
    {
        $account = $this->mailbox();
        $id = $this->postJson('/mail/accounts/'.$account->id.'/identities', ['name' => 'Support team', 'address' => 'attacker@example.test'])->assertOk()->json('data.id');
        $this->assertSame($account->remote_login, MailIdentity::query()->findOrFail($id)->address);
        $draft = $account->drafts()->create(['content' => ['identity_id' => $id, 'to' => 'recipient@example.test', 'text' => 'Body', 'plain_text' => true], 'revision' => 1]);
        $this->mock(DraftSmtpTransport::class)->shouldReceive('deliver')->once()->withArgs(fn ($context, Email $email): bool => $email->getFrom()[0]->getAddress() === $account->remote_login && $email->getFrom()[0]->getName() === 'Support team' && $email->getHtmlBody() === null)->andReturn(['state' => 'complete']);
        $this->postJson('/mail/accounts/'.$account->id.'/drafts/'.$draft->id.'/send', ['revision' => 1, 'idempotency_key' => (string) Str::uuid()])->assertOk();
    }

    public function test_inline_images_are_authorized_and_embedded_as_cid_parts(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test'], 'revision' => 1]);
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lR8AAAAASUVORK5CYII=');
        $upload = UploadedFile::fake()->createWithContent('image.png', $bytes);
        $base = '/mail/accounts/'.$account->id.'/drafts/'.$draft->id;
        $id = $this->postJson($base.'/attachments', ['file' => $upload])->assertCreated()->json('data.id');
        $this->get($base.'/attachments/'.$id.'/preview')->assertOk()->assertHeader('Content-Type', 'image/png');
        $draft->update(['content' => ['to' => 'recipient@example.test', 'html' => '<p>Inline<img src="cid:kmail-'.$id.'@kmail.local"></p>', 'text' => 'Inline']]);
        $captured = null;
        $this->mock(DraftSmtpTransport::class)->shouldReceive('deliver')->once()->andReturnUsing(function ($context, Email $email) use (&$captured): array {
            $captured = $email;

            return ['state' => 'complete'];
        });
        $this->postJson($base.'/send', ['revision' => 1, 'idempotency_key' => (string) Str::uuid()])->assertOk();
        $this->assertSame('kmail-'.$id.'@kmail.local', $captured->getAttachments()[0]->getContentId());
        $this->assertStringContainsString('cid:kmail-'.$id, $captured->getHtmlBody());
    }

    public function test_required_scanning_refuses_unscanned_uploads_and_discard_checks_revision(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['subject' => 'Review'], 'revision' => 1]);
        $base = '/mail/accounts/'.$account->id.'/drafts/'.$draft->id;
        config(['security.attachments.require_scan' => true]);
        $this->mock(AttachmentScanner::class)->shouldReceive('scan')->once()->andReturn('unavailable');
        $this->postJson($base.'/attachments', ['file' => UploadedFile::fake()->createWithContent('file.txt', 'Text')])->assertUnprocessable();
        $this->assertDatabaseCount('private_attachments', 0);
        $this->deleteJson($base, ['revision' => 2, 'confirmed' => true])->assertConflict();
        $lock = Cache::lock('kmail.remote-draft.'.$account->id.'.'.$draft->id, 180);
        $this->assertTrue($lock->get());
        try {
            $this->deleteJson($base, ['revision' => 1, 'confirmed' => true])->assertConflict();
            $this->assertSame('editing', $draft->fresh()->status);
        } finally {
            $lock->release();
        }
        $this->deleteJson($base, ['revision' => 1, 'confirmed' => true])->assertOk();
        $this->assertSame('discarded', $draft->fresh()->status);
    }

    public function test_signature_tab_saves_default_sender_name_and_applies_it_to_outgoing_mail(): void
    {
        $account = $this->mailbox();
        $base = '/mail/accounts/'.$account->id;
        $this->putJson($base.'/signature', ['text' => 'Regards', 'sent_from_name' => 'Customer support'])
            ->assertOk()->assertJsonPath('data.sent_from_name', 'Customer support');
        $this->assertSame('Customer support', $account->fresh()->display_name);
        $this->getJson($base.'/signature')->assertOk()->assertJsonPath('data.sent_from_name', 'Customer support');
        $this->getJson('/mail/settings')->assertOk()->assertJsonPath('page.sent_from_name', 'Customer support');
        $this->get('/mail/settings')->assertOk()->assertSee('Settings categories')->assertSee('Sent from name')->assertSee('settings-panel-signatures');
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test', 'text' => 'Body'], 'revision' => 1]);
        $this->mock(DraftSmtpTransport::class)->shouldReceive('deliver')->once()
            ->withArgs(fn ($context, Email $email): bool => $email->getFrom()[0]->getName() === 'Customer support' && $email->getFrom()[0]->getAddress() === $account->remote_login)
            ->andReturn(['state' => 'complete']);

        $this->postJson($base.'/drafts/'.$draft->id.'/send', ['revision' => 1, 'idempotency_key' => (string) Str::uuid()])->assertOk();

        $this->putJson($base.'/signature', ['sent_from_name' => "Injected\r\nBcc: other@example.test"])->assertUnprocessable();
        $this->assertSame('Customer support', $account->fresh()->display_name);
        $foreign = MailAccount::factory()->create();
        $this->putJson('/mail/accounts/'.$foreign->id.'/signature', ['sent_from_name' => 'Foreign'])->assertNotFound();
        $this->assertNotSame('Foreign', $foreign->fresh()->display_name);
        $this->putJson($base.'/signature', ['text' => 'Regards'])->assertOk();
        $this->assertSame('Customer support', $account->fresh()->display_name);
        $this->putJson($base.'/signature', ['sent_from_name' => ''])->assertOk();
        $this->assertNull($account->fresh()->display_name);
    }
}
