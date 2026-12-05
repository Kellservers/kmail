<?php

namespace Tests\Feature\Webmail;

use App\Application\Identity\ServerIdentity;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Models\Draft;
use App\Models\MailAccount;
use App\Models\PrivateAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class DraftComposerTest extends TestCase
{
    use RefreshDatabase;

    private function mailbox(): MailAccount
    {
        Storage::fake('local');
        Storage::fake('webmail');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock')]);
        Storage::disk('local')->put('installed.lock', 'installed');
        $account = MailAccount::factory()->create();
        $this->actingAs($account->user, 'web')->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint(), 'webmail.account_id' => $account->id]);

        return $account;
    }

    private function content(int $revision = 0): array
    {
        return ['revision' => $revision, 'to' => 'recipient@example.test', 'cc' => '', 'bcc' => '',
            'subject' => 'Draft test', 'html' => '<p>Hello <strong>there</strong></p>', 'text' => 'Hello there'];
    }

    public function test_ajax_composer_saves_encrypted_content_and_rejects_stale_revisions(): void
    {
        $account = $this->mailbox();
        $response = $this->postJson('/mail/accounts/'.$account->id.'/drafts', $this->content())->assertCreated()->assertJsonPath('data.revision', 1);
        $id = $response->json('data.id');
        $draft = Draft::query()->findOrFail($id);
        $this->assertStringNotContainsString('Hello', $draft->getRawOriginal('content'));
        $this->assertSame('Hello there', $draft->content['text']);

        $this->patchJson('/mail/accounts/'.$account->id.'/drafts/'.$id, [...$this->content(1), 'subject' => 'Updated'])
            ->assertOk()->assertJsonPath('data.revision', 2);
        $this->patchJson('/mail/accounts/'.$account->id.'/drafts/'.$id, $this->content(1))->assertConflict();

        $this->assertSame('Updated', $draft->fresh()->content['subject']);
    }

    public function test_uploads_are_private_account_scoped_and_removable_over_ajax(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => [], 'revision' => 1]);
        $base = '/mail/accounts/'.$account->id.'/drafts/'.$draft->id.'/attachments';

        $response = $this->postJson($base, ['file' => UploadedFile::fake()->create('report.pdf', 10, 'application/pdf')])
            ->assertCreated()->assertJsonPath('data.filename', 'report.pdf')->assertJsonMissingPath('data.storage_key');
        $attachment = PrivateAttachment::query()->findOrFail($response->json('data.id'));
        Storage::disk('webmail')->assertExists($attachment->storage_key);
        $this->assertSame($account->id, $attachment->account_id);
        $this->assertSame('private', Storage::disk('webmail')->getVisibility($attachment->storage_key));
        $this->deleteJson($base.'/'.$attachment->id)->assertOk();
        Storage::disk('webmail')->assertMissing($attachment->storage_key);
        $this->assertModelMissing($attachment);
    }

    public function test_foreign_accounts_and_drafts_cannot_be_modified_or_uploaded_to(): void
    {
        $account = $this->mailbox();
        $foreign = MailAccount::factory()->create();
        $draft = $foreign->drafts()->create(['content' => [], 'revision' => 1]);

        $this->postJson('/mail/accounts/'.$foreign->id.'/drafts', $this->content())->assertNotFound();
        $this->patchJson('/mail/accounts/'.$account->id.'/drafts/'.$draft->id, $this->content(1))->assertNotFound();
        $this->postJson('/mail/accounts/'.$account->id.'/drafts/'.$draft->id.'/attachments', ['file' => UploadedFile::fake()->create('file.pdf', 1)])
            ->assertNotFound();

        $this->assertDatabaseCount('private_attachments', 0);
    }

    public function test_attachment_total_size_limit_and_subject_validation_preserve_the_draft(): void
    {
        $account = $this->mailbox();
        config(['webmail.max_attachment_bytes' => 2048]);
        $draft = $account->drafts()->create(['content' => ['subject' => 'Original'], 'revision' => 1]);
        $base = '/mail/accounts/'.$account->id.'/drafts/'.$draft->id;
        $this->postJson($base.'/attachments', ['file' => UploadedFile::fake()->create('first.txt', 2)])->assertCreated();
        $this->postJson($base.'/attachments', ['file' => UploadedFile::fake()->create('second.txt', 1)])->assertUnprocessable();
        $this->patchJson($base, [...$this->content(1), 'subject' => "Invalid\r\nBcc: other@test.invalid"])->assertUnprocessable();

        $this->assertSame('Original', $draft->fresh()->content['subject']);
        $this->assertDatabaseCount('private_attachments', 1);
    }

    public function test_inbox_renders_one_composer_and_moves_compose_outside_sidebar_scroll_area(): void
    {
        $this->mailbox();

        $response = $this->get('/mail/inbox')->assertOk()->assertSee('mailComposer(', false)
            ->assertSee('Edit in full screen')->assertSee('Drop files here or click to attach')
            ->assertSee('km-scrollbar-hidden', false)->assertDontSee('Write your reply...');

        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'data-sidebar-navigation'), strpos($html, 'data-inbox-action="compose"'));
        $this->assertSame(1, substr_count($html, 'x-ref="editor"'));
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($document);
        $this->assertSame(1, $xpath->query('//*[@x-ref="editor" and not(@x-ignore)]/*[@data-editor-mount and @x-ignore]')->length);
    }

    public function test_fresh_compose_saves_and_sends_without_reopening_the_draft(): void
    {
        $account = $this->mailbox();
        $base = '/mail/accounts/'.$account->id.'/drafts';
        $saved = $this->postJson($base, $this->content())->assertCreated();
        $id = $saved->json('data.id');
        $this->mock(DraftSmtpTransport::class)->shouldReceive('deliver')->once()
            ->withArgs(fn ($context, Email $email): bool => $context->accountId === $account->id && $email->getTo()[0]->getAddress() === 'recipient@example.test' && $email->getTextBody() === 'Hello there')
            ->andReturn(['state' => 'complete']);

        $this->postJson($base.'/'.$id.'/send', ['revision' => $saved->json('data.revision'), 'idempotency_key' => (string) Str::uuid()])
            ->assertOk()->assertJsonPath('data.state', 'complete');

        $this->assertSame('sent', Draft::query()->findOrFail($id)->status);
    }

    public function test_draft_pages_show_most_recently_updated_first(): void
    {
        $account = $this->mailbox();
        $drafts = [];
        for ($index = 0; $index < 27; $index++) {
            $drafts[] = $account->drafts()->create(['revision' => 1, 'content' => ['subject' => 'Draft '.$index], 'updated_at' => now()]);
            $drafts[$index]->forceFill(['updated_at' => now()->subMinutes(27 - $index)])->saveQuietly();
        }

        $first = $this->getJson('/mail/accounts/'.$account->id.'/drafts')->assertOk()->json('data.messages');
        $second = $this->getJson('/mail/accounts/'.$account->id.'/drafts?page=2')->assertOk()->json('data.messages');

        $this->assertSame($drafts[26]->id, $first[0]['id']);
        $this->assertSame($drafts[2]->id, $first[24]['id']);
        $this->assertSame([$drafts[1]->id, $drafts[0]->id], array_column($second, 'id'));
    }
}
