<?php

namespace Tests\Feature\Webmail;

use App\Application\Identity\ServerIdentity;
use App\Application\Mail\LiveMailbox;
use App\Application\Mail\SafeEmailHtml;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Models\Label;
use App\Models\MailAccount;
use App\Models\MailFolder;
use App\Models\MessageReference;
use App\Models\MutationOperation;
use App\Models\OutboundMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class LiveMailboxTest extends TestCase
{
    use RefreshDatabase;

    private function mailbox(): MailAccount
    {
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installed.lock')]);
        Storage::disk('local')->put('installed.lock', 'installed');
        $account = MailAccount::factory()->create();
        $this->actingAs($account->user)->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint(), 'webmail.account_id' => $account->id]);

        return $account;
    }

    public function test_real_mail_data_endpoint_is_scoped_to_the_authenticated_mailbox(): void
    {
        $account = $this->mailbox();
        $this->mock(LiveMailbox::class)->shouldReceive('listing')->once()->withArgs(fn ($context, $section, $page): bool => $context->accountId === $account->id && $section === 'inbox' && $page === 1)
            ->andReturn(['messages' => [['id' => 'opaque-id', 'subject' => 'Real server subject']], 'total' => 1, 'page' => 1, 'has_more' => false]);

        $this->getJson('/mail/accounts/'.$account->id.'/messages?section=inbox')->assertOk()->assertJsonPath('data.messages.0.subject', 'Real server subject');
        $this->getJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/messages?section=inbox')->assertNotFound();
    }

    public function test_moves_are_validated_and_scoped_to_the_authenticated_account(): void
    {
        $account = $this->mailbox();
        $id = (string) Str::uuid();
        $this->mock(LiveMailbox::class)->shouldReceive('move')->once()
            ->withArgs(fn ($context, $message, $destination): bool => $context->accountId === $account->id && $message === $id && $destination === 'archive')
            ->andReturn(['id' => $id, 'destination' => 'archive']);
        $url = '/mail/accounts/'.$account->id.'/messages/'.$id.'/move';
        $this->postJson($url, ['destination' => 'archive'])->assertOk()->assertJsonPath('data.destination', 'archive');
        $this->postJson($url, ['destination' => 'arbitrary-folder'])->assertUnprocessable();
        $this->postJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/messages/'.$id.'/move', ['destination' => 'trash'])->assertNotFound();
    }

    public function test_unsafe_or_unavailable_moves_return_a_recoverable_error(): void
    {
        $account = $this->mailbox();
        $this->mock(LiveMailbox::class)->shouldReceive('move')->once()->andThrow(new HttpException(409, 'This server does not support safe UID MOVE.'));
        $this->postJson('/mail/accounts/'.$account->id.'/messages/'.Str::uuid().'/move', ['destination' => 'spam'])->assertConflict();
    }

    public function test_permanent_deletion_requires_confirmation_and_account_ownership(): void
    {
        $account = $this->mailbox();
        $id = (string) Str::uuid();
        $this->mock(LiveMailbox::class)->shouldReceive('permanentlyDelete')->once()
            ->withArgs(fn ($context, $message): bool => $context->accountId === $account->id && $message === $id)
            ->andReturn(['id' => $id, 'deleted' => true]);
        $url = '/mail/accounts/'.$account->id.'/messages/'.$id;
        $this->deleteJson($url)->assertUnprocessable();
        $this->deleteJson($url, ['confirmed' => false])->assertUnprocessable();
        $this->deleteJson($url, ['confirmed' => true])->assertOk()->assertJsonPath('data.deleted', true);
        $this->deleteJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/messages/'.$id, ['confirmed' => true])->assertNotFound();
    }

    public function test_restore_moves_the_owned_message_to_inbox(): void
    {
        $account = $this->mailbox();
        $id = (string) Str::uuid();
        $this->mock(LiveMailbox::class)->shouldReceive('move')->once()->withArgs(fn ($context, $message, $destination): bool => $context->accountId === $account->id && $message === $id && $destination === 'inbox')->andReturn(['id' => $id, 'destination' => 'inbox']);
        $this->postJson('/mail/accounts/'.$account->id.'/messages/'.$id.'/move', ['destination' => 'inbox'])->assertOk()->assertJsonPath('data.destination', 'inbox');
    }

    public function test_real_delete_and_restore_reject_stale_and_foreign_references(): void
    {
        $account = $this->mailbox();
        $folder = MailFolder::factory()->for($account, 'account')->create(['remote_path' => 'INBOX']);
        $reference = MessageReference::factory()->create(['folder_id' => $folder->id, 'account_id' => $account->id, 'resolution_state' => 'moved']);
        $url = '/mail/accounts/'.$account->id.'/messages/'.$reference->id;
        $this->deleteJson($url, ['confirmed' => true])->assertConflict();
        $this->postJson($url.'/move', ['destination' => 'inbox'])->assertConflict();
        $foreign = MessageReference::factory()->create();
        $this->deleteJson('/mail/accounts/'.$account->id.'/messages/'.$foreign->id, ['confirmed' => true])->assertNotFound();
        $this->assertSame('moved', $reference->fresh()->resolution_state);
    }

    public function test_folder_navigation_and_mapping_are_scoped_to_the_mailbox(): void
    {
        $account = $this->mailbox();
        $folder = MailFolder::factory()->for($account, 'account')->create(['remote_path' => 'Projects']);
        $foreign = MailFolder::factory()->create();
        $this->mock(LiveMailbox::class)->shouldReceive('folders')->twice()->andReturn([['id' => $folder->id, 'name' => 'Projects', 'path' => 'Projects', 'depth' => 0, 'role' => null]]);
        $this->getJson('/mail/accounts/'.$account->id.'/folders')->assertOk()->assertJsonPath('data.0.name', 'Projects');
        $this->putJson('/mail/accounts/'.$account->id.'/folder-mapping', ['mapping' => ['archive' => $folder->id]])->assertOk();
        $this->assertSame('archive', $folder->fresh()->role);
        $this->putJson('/mail/accounts/'.$account->id.'/folder-mapping', ['mapping' => ['trash' => $foreign->id]])->assertUnprocessable();
        $this->putJson('/mail/accounts/'.$account->id.'/folder-mapping', ['mapping' => ['trash' => $folder->id, 'archive' => $folder->id]])->assertUnprocessable();
        $this->getJson('/mail/folder/'.$folder->id)->assertOk()->assertJsonPath('page.key', 'folder:'.$folder->id)->assertJsonPath('page.title', 'Projects');
        $this->getJson('/mail/folder/'.$foreign->id)->assertNotFound();
    }

    public function test_interrupted_moves_are_private_and_running_moves_cannot_be_unlocked(): void
    {
        $account = $this->mailbox();
        $folder = MailFolder::factory()->for($account, 'account')->create();
        $reference = MessageReference::factory()->create(['account_id' => $account->id, 'folder_id' => $folder->id, 'resolution_state' => 'move_uncertain']);
        $operation = new MutationOperation(['kind' => 'move', 'state' => 'pending', 'reconciliation' => ['destination' => 'archive']]);
        $operation->account_id = $account->id;
        $operation->message_reference_id = $reference->id;
        $operation->save();
        $this->getJson('/mail/accounts/'.$account->id.'/move-recovery')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $operation->id);
        $url = '/mail/accounts/'.$account->id.'/move-recovery/'.$operation->id;
        $this->postJson($url, ['resolve' => true])->assertConflict();
        $this->postJson($url, [])->assertUnprocessable();
        $foreign = MailAccount::factory()->create();
        $foreignOperation = new MutationOperation(['kind' => 'move', 'state' => 'uncertain']);
        $foreignOperation->account_id = $foreign->id;
        $foreignOperation->save();
        $this->postJson('/mail/accounts/'.$account->id.'/move-recovery/'.$foreignOperation->id, ['resolve' => false])->assertNotFound();
        $this->assertSame('move_uncertain', $reference->fresh()->resolution_state);
    }

    public function test_signature_settings_are_saved_per_mailbox_and_included_in_composer(): void
    {
        $account = $this->mailbox();
        $url = '/mail/accounts/'.$account->id.'/signature';
        $this->putJson($url, ['text' => "Regards,\nKmail user"])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data.text', "Regards,\nKmail user");
        $this->getJson('/mail/settings')->assertOk()->assertJsonPath('page.signature', "Regards,\nKmail user");
        $this->putJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/signature', ['text' => 'Foreign'])->assertNotFound();
        $this->putJson($url, ['text' => str_repeat('x', 10001)])->assertUnprocessable();
        $this->putJson($url, ['text' => ''])->assertOk();
        $this->getJson($url)->assertJsonPath('data.text', '');
    }

    public function test_folder_management_requires_confirmation_and_account_ownership(): void
    {
        $account = $this->mailbox();
        $url = '/mail/accounts/'.$account->id.'/folder-actions';
        $this->postJson($url, ['action' => 'delete', 'folder' => (string) Str::uuid()])->assertUnprocessable();
        $foreign = MailFolder::factory()->create();
        $this->postJson($url, ['action' => 'delete', 'folder' => $foreign->id, 'confirmed' => true])->assertNotFound();
        $this->mock(LiveMailbox::class)->shouldReceive('manageFolder')->once()->withArgs(fn ($context, $action, $id, $name, $parent): bool => $context->accountId === $account->id && $action === 'create' && $id === null && $name === 'Projects' && $parent === null)->andReturn(['complete' => true]);
        $this->postJson($url, ['action' => 'create', 'name' => 'Projects'])->assertOk()->assertJsonPath('data.complete', true);
    }

    public function test_rich_signature_preserves_editor_formatting_and_removes_unsafe_content(): void
    {
        $account = $this->mailbox();
        $url = '/mail/accounts/'.$account->id.'/signature';
        $html = '<p style="text-align: center; position: fixed"><strong>Regards</strong> <span style="color: #123456; background: url(https://tracker.test)">Team</span></p><script>alert(1)</script><a href="javascript:alert(1)">Unsafe</a>';
        $response = $this->putJson($url, ['text' => 'Forged alternative', 'html' => $html])->assertOk();
        $saved = $response->json('data.html');
        $this->assertStringContainsString('<strong>Regards</strong>', $saved);
        $this->assertStringContainsString('text-align: center', $saved);
        $this->assertStringContainsString('color: #123456', $saved);
        foreach (['script', 'javascript:', 'position', 'background', 'tracker.test'] as $unsafe) {
            $this->assertStringNotContainsString($unsafe, $saved);
        }
        $this->assertStringContainsString('Regards', $response->json('data.text'));
        $this->assertStringNotContainsString('Forged alternative', $response->json('data.text'));
        $this->getJson($url)->assertJsonPath('data.html', $saved);
        $this->getJson('/mail/settings')->assertJsonPath('page.signature_html', $saved);
        $this->putJson($url, ['text' => '', 'html' => '<p><br></p>'])->assertOk()->assertJsonPath('data.html', '');
    }

    public function test_storage_quota_reads_the_login_snapshot_without_contacting_imap(): void
    {
        $account = $this->mailbox();
        $this->mock(LiveMailbox::class)->shouldNotReceive('quota');
        $this->withSession(['webmail.quota' => [$account->id => ['supported' => true, 'used_bytes' => 1024, 'limit_bytes' => 4096, 'percent' => 25]]]);
        $this->getJson('/mail/accounts/'.$account->id.'/quota')->assertOk()->assertJsonPath('data.used_bytes', 1024)->assertJsonPath('data.percent', 25);
        $this->getJson('/mail/accounts/'.$account->id.'/quota')->assertOk()->assertJsonPath('data.used_bytes', 1024);
        $this->getJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/quota')->assertNotFound();
    }

    public function test_missing_quota_snapshot_requires_login_instead_of_fetching_imap(): void
    {
        $account = $this->mailbox();
        $this->mock(LiveMailbox::class)->shouldNotReceive('quota');
        $this->getJson('/mail/accounts/'.$account->id.'/quota')->assertOk()->assertJsonPath('data.supported', false)->assertJsonMissingPath('data.used_bytes');
    }

    public function test_labels_are_local_account_scoped_and_apply_atomically(): void
    {
        $account = $this->mailbox();
        $base = '/mail/accounts/'.$account->id.'/labels';
        $label = $this->postJson($base, ['title' => 'Projects', 'color' => '#123456'])->assertOk()->json('data.id');
        $folder = MailFolder::factory()->for($account, 'account')->create();
        $reference = MessageReference::factory()->create(['account_id' => $account->id, 'folder_id' => $folder->id]);
        $foreign = MessageReference::factory()->create();
        $this->postJson($base.'/'.$label.'/messages', ['messages' => [$reference->id, $foreign->id], 'apply' => true])->assertUnprocessable();
        $this->assertDatabaseCount('message_labels', 0);
        $this->postJson($base.'/'.$label.'/messages', ['messages' => [$reference->id], 'apply' => true])->assertOk();
        $this->assertDatabaseHas('message_labels', ['account_id' => $account->id, 'label_id' => $label, 'message_reference_id' => $reference->id, 'sync_status' => 'local']);
        $this->postJson($base.'/'.$label.'/messages', ['messages' => [$reference->id], 'apply' => false])->assertOk();
        $this->assertDatabaseCount('message_labels', 0);
        $this->patchJson($base.'/'.$label, ['title' => 'Renamed', 'color' => '#abcdef'])->assertOk();
        $this->getJson('/mail/label/'.$label)->assertOk()->assertJsonPath('page.title', 'Renamed');
        $this->postJson($base, ['title' => 'Renamed', 'color' => '#abcdef'])->assertUnprocessable();
        $this->patchJson($base.'/'.$label, ['title' => 'Renamed', 'color' => 'url(evil)'])->assertUnprocessable();
        $foreignLabel = Label::factory()->create();
        $this->patchJson($base.'/'.$foreignLabel->id, ['title' => 'No', 'color' => '#123456'])->assertNotFound();
        $this->deleteJson($base.'/'.$label)->assertUnprocessable();
        $this->deleteJson($base.'/'.$label, ['confirmed' => true])->assertOk();
    }

    public function test_part_downloads_are_private_attachments_and_validate_account_ownership(): void
    {
        $account = $this->mailbox();
        $id = (string) Str::uuid();
        $this->mock(LiveMailbox::class)->shouldReceive('attachment')->once()->withArgs(fn ($context, $message, $part): bool => $context->accountId === $account->id && $message === $id && $part === '2')->andReturn(['name' => 'report.txt', 'content' => 'Private bytes']);
        $this->get('/mail/accounts/'.$account->id.'/messages/'.$id.'/parts/2')->assertOk()->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('X-Content-Type-Options', 'nosniff')->assertDownload('report.txt')->assertStreamedContent('Private bytes');
        $this->getJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/messages/'.$id.'/parts/2')->assertNotFound();
    }

    public function test_print_view_escapes_mail_content_and_contains_no_application_shell(): void
    {
        $account = $this->mailbox();
        $id = (string) Str::uuid();
        $this->mock(LiveMailbox::class)->shouldReceive('read')->once()->andReturn(['subject' => '<script>bad()</script>', 'sender' => 'Sender', 'address' => 'sender@example.test', 'to' => [$account->display_address], 'date' => 'Today', 'body' => '<img src=x onerror=bad()>']);
        $this->get('/mail/accounts/'.$account->id.'/messages/'.$id.'/print')->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>', false)->assertDontSee('data-inbox-design');
    }

    public function test_search_is_validated_before_server_access(): void
    {
        $account = $this->mailbox();
        $this->mock(LiveMailbox::class)->shouldNotReceive('listing');
        $this->getJson('/mail/accounts/'.$account->id.'/messages?section=inbox&q='.urlencode('raw:EXPUNGE'))->assertUnprocessable();
    }

    public function test_drafts_reopen_with_content_and_attachments_only_for_their_owner(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['subject' => 'Continue this', 'text' => 'Existing text', 'html' => '<p>Existing text</p>'], 'revision' => 3]);

        $this->getJson('/mail/accounts/'.$account->id.'/drafts/'.$draft->id)->assertOk()
            ->assertJsonPath('data.content.subject', 'Continue this')->assertJsonPath('data.revision', 3)->assertJsonCount(0, 'data.attachments');
        $foreign = MailAccount::factory()->create();
        $this->getJson('/mail/accounts/'.$foreign->id.'/drafts/'.$draft->id)->assertNotFound();
    }

    public function test_sending_uses_authenticated_from_and_is_idempotent(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test', 'subject' => 'Send me', 'text' => 'Real content'], 'revision' => 1]);
        $key = (string) Str::uuid();
        $this->mock(DraftSmtpTransport::class)->shouldReceive('deliver')->once()->withArgs(fn ($context, Email $email): bool => $context->accountId === $account->id && $email->getFrom()[0]->getAddress() === $account->remote_login && $email->getTextBody() === 'Real content')->andReturn(['state' => 'complete']);

        $url = '/mail/accounts/'.$account->id.'/drafts/'.$draft->id.'/send';
        $this->postJson($url, ['revision' => 1, 'idempotency_key' => $key, 'from' => 'spoofed@example.test'])->assertOk()->assertJsonPath('data.state', 'complete');
        $this->postJson($url, ['revision' => 1, 'idempotency_key' => $key])->assertOk();
        $this->postJson($url, ['revision' => 1, 'idempotency_key' => (string) Str::uuid()])->assertConflict();

        $this->assertSame('sent', $draft->fresh()->status);
        $this->assertDatabaseCount('outbound_messages', 1);
        $this->assertNotNull(OutboundMessage::query()->sole()->accepted_at);
    }

    public function test_uncertain_submission_preserves_the_draft_and_blocks_another_send(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test', 'text' => 'Do not duplicate'], 'revision' => 1]);
        $this->mock(DraftSmtpTransport::class)->shouldReceive('deliver')->once()->andReturn(['state' => 'uncertain']);
        $url = '/mail/accounts/'.$account->id.'/drafts/'.$draft->id.'/send';

        $this->postJson($url, ['revision' => 1, 'idempotency_key' => (string) Str::uuid()])->assertConflict()->assertJsonPath('data.state', 'uncertain');
        $this->postJson($url, ['revision' => 1, 'idempotency_key' => (string) Str::uuid()])->assertConflict();

        $this->assertSame('Do not duplicate', $draft->fresh()->content['text']);
        $this->assertSame('uncertain', $draft->fresh()->status);
    }

    public function test_invalid_recipients_do_not_start_delivery(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['to' => "recipient@example.test\r\nBcc: stolen@example.test", 'text' => 'Preserve me'], 'revision' => 1]);
        $this->mock(DraftSmtpTransport::class)->shouldNotReceive('deliver');

        $this->postJson('/mail/accounts/'.$account->id.'/drafts/'.$draft->id.'/send', ['revision' => 1, 'idempotency_key' => (string) Str::uuid()])
            ->assertUnprocessable();

        $this->assertSame('editing', $draft->fresh()->status);
        $this->assertDatabaseCount('outbound_messages', 0);
    }

    public function test_rich_text_is_sanitized_without_losing_safe_formatting(): void
    {
        $result = app(SafeEmailHtml::class)->sanitize('<p>Hello <strong>world</strong></p><script>alert(1)</script><img src="https://tracker.test/pixel"><a href="javascript:alert(1)">Bad link</a>');

        $this->assertStringContainsString('<strong>world</strong>', $result);
        $this->assertStringNotContainsString('<script', $result);
        $this->assertStringNotContainsString('<img', $result);
        $this->assertStringNotContainsString('javascript:', $result);
    }

    public function test_incoming_email_preserves_sender_design_and_blocks_active_content(): void
    {
        $html = '<html><head><style>:root{color-scheme:light}body{background:#f5f7fb}.ticket{padding:32px}@media(max-width:600px){.ticket{width:100%}}</style></head><body style="margin:0"><table class="ticket" width="600" bgcolor="#ffffff"><tr><td style="font-family:Arial;color:#111827">Ticket created</td></tr></table><img src="https://example.test/logo.png"><script>alert(1)</script><svg onload="alert(1)"><circle /></svg><img src="data:image/svg+xml;base64,PHN2Zz4="><img src="https://example.test/unsafe.svg"><a href="javascript:alert(1)" onclick="alert(1)">Unsafe</a><iframe src="https://example.test"></iframe><meta http-equiv="refresh" content="0;url=https://example.test"></body></html>';

        $result = app(SafeEmailHtml::class)->incoming($html);

        $this->assertStringContainsString('<style>:root{color-scheme:light}', $result);
        $this->assertStringContainsString('@media(max-width:600px)', $result);
        $this->assertStringContainsString('class="ticket" width="600" bgcolor="#ffffff"', $result);
        $this->assertStringContainsString('style="font-family:Arial;color:#111827"', $result);
        $this->assertStringContainsString('src="https://example.test/logo.png"', $result);
        $this->assertStringContainsString("script-src 'none'", $result);
        foreach (['<script', '<svg', '<iframe', 'onclick', 'onload', 'javascript:', 'image/svg+xml', 'unsafe.svg', 'http-equiv="refresh"'] as $unsafe) {
            $this->assertStringNotContainsString($unsafe, $result);
        }
        $this->assertSame('', app(SafeEmailHtml::class)->incoming(''));
    }

    public function test_send_rejects_a_stale_saved_draft_revision(): void
    {
        $account = $this->mailbox();
        $draft = $account->drafts()->create(['content' => ['to' => 'recipient@example.test', 'text' => 'New version'], 'revision' => 2]);
        $this->mock(DraftSmtpTransport::class)->shouldNotReceive('deliver');

        $this->postJson('/mail/accounts/'.$account->id.'/drafts/'.$draft->id.'/send', ['revision' => 1, 'idempotency_key' => (string) Str::uuid()])->assertConflict();

        $this->assertSame('editing', $draft->fresh()->status);
    }

    public function test_unread_badge_endpoint_returns_only_the_accounts_unread_count(): void
    {
        $account = $this->mailbox();
        $this->mock(LiveMailbox::class)->shouldReceive('unreadCount')->once()
            ->withArgs(fn ($context): bool => $context->accountId === $account->id)->andReturn(3);

        $this->getJson('/mail/accounts/'.$account->id.'/unread')->assertOk()->assertJsonPath('data.unread', 3);
        $this->getJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/unread')->assertNotFound();
    }

    public function test_mark_read_is_an_authorized_post_and_returns_the_confirmed_inbox_count(): void
    {
        $account = $this->mailbox();
        $this->mock(LiveMailbox::class)->shouldReceive('markRead')->once()
            ->withArgs(fn ($context, $id): bool => $context->accountId === $account->id && $id === 'message-id')
            ->andReturn(['id' => 'message-id', 'unread' => false, 'inbox_unread' => 2]);

        $this->postJson('/mail/accounts/'.$account->id.'/messages/message-id/read')->assertOk()
            ->assertJsonPath('data.unread', false)->assertJsonPath('data.inbox_unread', 2);
        $this->postJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/messages/message-id/read')->assertNotFound();
    }

    public function test_stars_are_updated_through_authorized_validated_ajax_requests(): void
    {
        $account = $this->mailbox();
        $this->mock(LiveMailbox::class)->shouldReceive('setStarred')->once()
            ->withArgs(fn ($context, $id, $starred): bool => $context->accountId === $account->id && $id === 'message-id' && $starred === true)
            ->andReturn(['id' => 'message-id', 'starred' => true]);

        $this->patchJson('/mail/accounts/'.$account->id.'/messages/message-id/star', ['starred' => true])
            ->assertOk()->assertJsonPath('data.starred', true);
        $this->patchJson('/mail/accounts/'.$account->id.'/messages/message-id/star', ['starred' => 'invalid'])->assertUnprocessable();
        $this->patchJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/messages/message-id/star', ['starred' => true])->assertNotFound();
    }
}
