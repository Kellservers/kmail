<?php

namespace Tests\Integration;

use App\Application\Delivery\SendDraft;
use App\Application\Mail\LiveMailbox;
use App\Application\Mail\RemoteDraftSync;
use App\Application\Mail\SnoozeMailbox;
use App\Contracts\Credentials\CredentialVault;
use App\Contracts\Providers\ProfileRegistry;
use App\Domain\Identity\AccountContext;
use App\Domain\Identity\Credential;
use App\Domain\Mail\MailCapabilities;
use App\Infrastructure\Mail\DraftSmtpTransport;
use App\Infrastructure\Mail\ProtocolProbe;
use App\Models\AccountCredential;
use App\Models\Label;
use App\Models\MailAccount;
use App\Models\MessageReference;
use App\Models\MutationOperation;
use App\Models\OutboundMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Mime\Email;
use Tests\TestCase;
use Webklex\PHPIMAP\IMAP;

class LiveMailboxProtocolTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_submission_listing_and_safe_reading_round_trip(): void
    {
        if (getenv('KMAIL_MAIL_INTEGRATION') !== '1') {
            $this->markTestSkipped('Run the disposable mail fixture.');
        }
        config(['security.mail.ca_file' => getenv('KMAIL_FIXTURE_CA'), 'security.mail.operation_timeout_seconds' => 5,
            'mailservers.profiles.default.imap' => ['host' => 'localhost', 'port' => (int) getenv('KMAIL_FIXTURE_IMAPS'), 'encryption' => 'implicit_tls'],
            'mailservers.profiles.default.smtp' => ['host' => 'localhost', 'port' => (int) getenv('KMAIL_FIXTURE_SMTPS'), 'encryption' => 'implicit_tls']]);
        $account = MailAccount::factory()->create(['remote_login' => 'fixture@localhost']);
        $context = new AccountContext($account->id, $account->user_id, 'default', 'fixture@localhost', new MailCapabilities);
        $this->mock(CredentialVault::class)->shouldReceive('get')->andReturn(new Credential('password', 'fixture-password', new \DateTimeImmutable('+5 minutes')));
        $subject = 'Live round trip '.Str::uuid();
        $draft = $account->drafts()->create(['content' => ['to' => 'fixture@localhost', 'subject' => $subject, 'text' => 'Live mailbox content'], 'revision' => 1]);

        $result = app(SendDraft::class)->handle($context, $draft->id, (string) Str::uuid());

        $this->assertContains($result['state'], ['complete', 'sent_copy_pending']);
        $listing = app(LiveMailbox::class)->listing($context, 'inbox');
        $message = collect($listing['messages'])->firstWhere('subject', $subject);
        $this->assertNotNull($message);
        $search = app(LiveMailbox::class)->listing($context, 'inbox', 1, 'subject:"'.$subject.'" is:unread');
        $this->assertContains($subject, array_column($search['messages'], 'subject'));
        $emptySearch = app(LiveMailbox::class)->listing($context, 'inbox', 1, 'subject:"missing-'.Str::uuid().'"');
        $this->assertSame(0, $emptySearch['total']);
        $label = new Label(['title' => 'Fixture label', 'color' => '#123456']);
        $label->account_id = $account->id;
        $label->save();
        MessageReference::query()->findOrFail($message['id'])->labels()->attach($label->id, ['account_id' => $account->id, 'sync_status' => 'local']);
        $this->assertContains($message['id'], array_column(app(LiveMailbox::class)->listing($context, 'label:'.$label->id)['messages'], 'id'));
        $this->assertGreaterThan(0, $listing['inbox_unread']);
        $this->assertSame($listing['inbox_unread'], app(LiveMailbox::class)->unreadCount($context));
        $this->assertTrue(app(LiveMailbox::class)->setStarred($context, $message['id'], true)['starred']);
        $this->assertTrue(app(LiveMailbox::class)->read($context, $message['id'])['starred']);
        $this->assertContains($message['id'], array_column(app(LiveMailbox::class)->listing($context, 'starred')['messages'], 'id'));
        $this->assertSame($listing['inbox_unread'], app(LiveMailbox::class)->unreadCount($context));
        $this->assertFalse(app(LiveMailbox::class)->setStarred($context, $message['id'], false)['starred']);
        $this->assertFalse(app(LiveMailbox::class)->read($context, $message['id'])['starred']);
        $this->assertNotContains($message['id'], array_column(app(LiveMailbox::class)->listing($context, 'starred')['messages'], 'id'));
        $read = app(LiveMailbox::class)->read($context, $message['id']);
        $this->assertStringContainsString('Live mailbox content', $read['body']);
        $this->assertSame('fixture@localhost', $read['address']);
        $this->assertSame($listing['inbox_unread'], app(LiveMailbox::class)->unreadCount($context));
        $marked = app(LiveMailbox::class)->markRead($context, $message['id']);
        $this->assertFalse($marked['unread']);
        $this->assertSame($listing['inbox_unread'] - 1, $marked['inbox_unread']);
        $this->assertSame($marked['inbox_unread'], app(LiveMailbox::class)->markRead($context, $message['id'])['inbox_unread']);
        $this->assertFalse(app(LiveMailbox::class)->read($context, $message['id'])['unread']);
        $profile = app(ProfileRegistry::class)->get('default');
        $client = app(ProtocolProbe::class)->imap($profile->imap, 'fixture@localhost', new Credential('password', 'fixture-password', new \DateTimeImmutable('+5 minutes')));
        $client->connect();
        foreach (['Archive', 'Junk', 'Trash'] as $folder) {
            if (! $client->getFolderByPath($folder)) {
                $client->createFolder($folder, false);
            }
        }
        $client->disconnect();
        foreach (['archive', 'spam', 'inbox', 'trash'] as $destination) {
            $oldId = $message['id'];
            $this->assertSame($destination, app(LiveMailbox::class)->move($context, $oldId, $destination)['destination']);
            $message = collect(app(LiveMailbox::class)->listing($context, $destination)['messages'])->firstWhere('subject', $subject);
            $this->assertNotNull($message);
            $this->assertNotSame($oldId, $message['id']);
            $this->assertTrue(MessageReference::query()->findOrFail($message['id'])->labels()->where('labels.id', $label->id)->exists());
        }

        $mailbox = app(LiveMailbox::class);
        $quota = $mailbox->quota($context);
        $this->assertIsBool($quota['supported']);
        $directory = $mailbox->folders($context);
        $this->assertContains('Archive', array_column($directory, 'path'));
        $trashFolder = collect($directory)->firstWhere('path', 'Trash');
        $this->assertContains($subject, array_column($mailbox->listing($context, 'folder:'.$trashFolder['id'])['messages'], 'subject'));

        $mailbox->move($context, $message['id'], 'inbox');
        $message = collect($mailbox->listing($context, 'inbox')['messages'])->firstWhere('subject', $subject);
        $this->assertNotNull($message);
        $mailbox->move($context, $message['id'], 'trash');
        $message = collect($mailbox->listing($context, 'trash')['messages'])->firstWhere('subject', $subject);
        $otherSubject = 'Preserve unrelated deleted message '.Str::uuid();
        $otherDraft = $account->drafts()->create(['content' => ['to' => 'fixture@localhost', 'subject' => $otherSubject, 'text' => 'Do not expunge me'], 'revision' => 1]);
        $sentOverride = $account->folders()->where('remote_path', 'Archive')->firstOrFail();
        $sentOverride->update(['role' => 'sent']);
        $sentResult = app(SendDraft::class)->handle($context, $otherDraft->id, (string) Str::uuid());
        $this->assertSame('complete', $sentResult['state']);
        $this->assertContains($otherSubject, array_column($mailbox->listing($context, 'sent')['messages'], 'subject'));
        $other = collect($mailbox->listing($context, 'inbox')['messages'])->firstWhere('subject', $otherSubject);
        $mailbox->move($context, $other['id'], 'trash');
        $other = collect($mailbox->listing($context, 'trash')['messages'])->firstWhere('subject', $otherSubject);
        $otherReference = MessageReference::query()->findOrFail($other['id']);
        $client->connect();
        $client->openFolder('Trash');
        $client->getConnection()->store(['\\Deleted'], $otherReference->uid, mode: '+', uid: IMAP::ST_UID)->validatedData();
        $client->disconnect();
        $this->assertTrue($mailbox->permanentlyDelete($context, $message['id'])['deleted']);
        $remaining = $mailbox->listing($context, 'trash');
        $this->assertNotContains($subject, array_column($remaining['messages'], 'subject'));
        $this->assertContains($otherSubject, array_column($remaining['messages'], 'subject'));
        $fallback = \Mockery::mock(LiveMailbox::class, [app(CredentialVault::class), app(ProfileRegistry::class), app(ProtocolProbe::class)])->makePartial()->shouldAllowMockingProtectedMethods();
        $fallback->shouldReceive('capabilities')->andReturn(['IMAP4REV1', 'UIDPLUS']);
        $this->assertSame('inbox', $fallback->move($context, $other['id'], 'inbox')['destination']);
        $restored = collect($mailbox->listing($context, 'inbox')['messages'])->firstWhere('subject', $otherSubject);
        $this->assertNotNull($restored);
        $this->assertNotContains($otherSubject, array_column($mailbox->listing($context, 'trash')['messages'], 'subject'));

        $sourceReference = MessageReference::query()->findOrFail($restored['id']);
        $sourceReference->update(['resolution_state' => 'move_uncertain']);
        $trash = $account->folders()->where('remote_path', 'Trash')->firstOrFail();
        $recovery = new MutationOperation(['kind' => 'move', 'state' => 'uncertain', 'reconciliation' => ['destination' => 'trash', 'target_path' => 'Trash', 'target_validity' => $trash->uidvalidity]]);
        $recovery->account_id = $account->id;
        $recovery->message_reference_id = $sourceReference->id;
        $recovery->save();
        $this->assertSame('retry_available', $mailbox->inspectMove($context, $recovery->id)['state']);
        $this->assertSame('move_uncertain', $sourceReference->fresh()->resolution_state);
        $client->connect();
        $client->openFolder('INBOX');
        $client->getConnection()->copyMessage('Trash', $sourceReference->uid, uid: IMAP::ST_UID)->validatedData();
        $client->disconnect();
        $this->assertSame('manual_review', $mailbox->inspectMove($context, $recovery->id)['state']);
        try {
            $mailbox->inspectMove($context, $recovery->id, true);
            $this->fail('Ambiguous moves must remain blocked.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
        $duplicate = collect($mailbox->listing($context, 'trash')['messages'])->firstWhere('subject', $otherSubject);
        $mailbox->permanentlyDelete($context, $duplicate['id']);
        $mailbox->inspectMove($context, $recovery->id, true);
        $this->assertSame('resolved', $sourceReference->fresh()->resolution_state);
        $mailbox->move($context, $sourceReference->id, 'trash');
        $completed = MutationOperation::query()->where('message_reference_id', $sourceReference->id)->where('state', 'complete')->firstOrFail();
        $completed->update(['state' => 'uncertain']);
        $sourceReference->update(['resolution_state' => 'move_uncertain']);
        $this->assertSame('destination_found', $mailbox->inspectMove($context, $completed->id)['state']);
        $mailbox->inspectMove($context, $completed->id, true);
        $this->assertSame('moved', $sourceReference->fresh()->resolution_state);
        $this->assertTrue($mailbox->manageFolder($context, 'create', null, 'Fixture Projects')['complete']);
        $managed = collect($mailbox->folders($context))->firstWhere('path', 'Fixture Projects');
        $this->assertNotNull($managed);
        $mailbox->manageFolder($context, 'rename', $managed['id'], 'Fixture Renamed');
        $renamed = collect($mailbox->folders($context))->firstWhere('path', 'Fixture Renamed');
        $this->assertSame($managed['id'], $renamed['id']);
        $this->assertTrue($mailbox->manageFolder($context, 'subscribe', $renamed['id'], null)['complete']);
        $this->assertTrue($mailbox->manageFolder($context, 'unsubscribe', $renamed['id'], null)['complete']);
        $liveTrashMessage = collect($mailbox->listing($context, 'trash')['messages'])->firstWhere('subject', $otherSubject);
        $trashReference = MessageReference::query()->findOrFail($liveTrashMessage['id']);
        $client->connect();
        $client->openFolder('Trash');
        $client->getConnection()->copyMessage('Fixture Renamed', $trashReference->uid, uid: IMAP::ST_UID)->validatedData();
        $client->disconnect();
        try {
            $mailbox->manageFolder($context, 'delete', $renamed['id'], null);
            $this->fail('Nonempty folders cannot be deleted.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
        $copied = $mailbox->listing($context, 'folder:'.$renamed['id'])['messages'][0];
        $mailbox->move($context, $copied['id'], 'trash');
        $this->assertTrue($mailbox->manageFolder($context, 'delete', $renamed['id'], null)['complete']);
        $this->assertNotContains('Fixture Renamed', array_column($mailbox->folders($context), 'path'));
        $mimeSubject = 'MIME fixture '.Str::uuid();
        $email = (new Email)->from('fixture@localhost')->to('fixture@localhost')->subject($mimeSubject)->text('Plain body')->html('<p>Hello <strong>formatted</strong><img src="https://example.test/pixel.png"></p>')->attach('Attachment bytes', 'report.txt', 'text/plain');
        app(DraftSmtpTransport::class)->deliver($context, $email);
        $mimeMessage = collect($mailbox->listing($context, 'inbox')['messages'])->firstWhere('subject', $mimeSubject);
        $mimeRead = $mailbox->read($context, $mimeMessage['id']);
        $this->assertCount(1, $mimeRead['attachments']);
        $this->assertSame('report.txt', $mimeRead['attachments'][0]['name']);
        $this->assertStringContainsString('<strong>formatted</strong>', $mimeRead['html']);
        $this->assertStringNotContainsString('<img', $mimeRead['html']);
        $this->assertTrue($mimeRead['has_remote_images']);
        $this->assertStringContainsString('<img', $mailbox->read($context, $mimeMessage['id'], true)['html']);
        $this->assertSame('Attachment bytes', $mailbox->attachment($context, $mimeMessage['id'], $mimeRead['attachments'][0]['id'])['content']);
        $this->assertStringContainsString('report.txt', $mailbox->attachment($context, $mimeMessage['id'], 'source')['content']);
        config(['features.background' => true, 'webmail.credentials.persistent' => true]);
        $background = new AccountCredential(['kind' => 'password', 'secret' => 'fixture-password', 'key_version' => 'app-key', 'expires_at' => now()->addDay()]);
        $background->account_id = $account->id;
        $background->save();
        $scheduledSubject = 'Scheduled fixture '.Str::uuid();
        $scheduledDraft = $account->drafts()->create(['content' => ['to' => 'fixture@localhost', 'subject' => $scheduledSubject, 'text' => 'Scheduled content'], 'revision' => 1, 'status' => 'scheduled']);
        $scheduledKey = (string) Str::uuid();
        $scheduledOperation = new MutationOperation(['kind' => 'scheduled_send', 'state' => 'pending', 'reconciliation' => ['draft_id' => $scheduledDraft->id, 'revision' => 1, 'send_key' => $scheduledKey, 'wake_at' => now()->subMinute()->toIso8601String()]]);
        $scheduledOperation->account_id = $account->id;
        $scheduledOperation->save();
        $this->artisan('kmail:process-scheduled')->assertSuccessful();
        $this->artisan('kmail:process-scheduled')->assertSuccessful();
        $this->assertContains($scheduledOperation->fresh()->state, ['complete', 'sent_copy_pending']);
        $this->assertSame(1, OutboundMessage::query()->where('idempotency_key', $scheduledKey)->count());
        $this->assertContains($scheduledSubject, array_column($mailbox->listing($context, 'inbox')['messages'], 'subject'));
        $client->connect();
        if (! $client->getFolderByPath('Drafts')) {
            $client->createFolder('Drafts', false);
        }
        $client->disconnect();
        $remoteDraft = $account->drafts()->create(['content' => ['to' => 'fixture@localhost', 'subject' => 'Remote draft '.Str::uuid(), 'text' => 'Draft content'], 'revision' => 1]);
        $syncKey = (string) Str::uuid();
        $sync = app(RemoteDraftSync::class);
        $this->assertSame('complete', $sync->sync($context, $remoteDraft->id, 1, $syncKey)['state']);
        $this->assertSame('complete', $sync->sync($context, $remoteDraft->id, 1, $syncKey)['state']);
        $this->assertNotNull($remoteDraft->fresh()->remote_reference_id);
        $allMail = $mailbox->listing($context, 'all-mail');
        $this->assertNotEmpty($allMail['cursor']);
        $this->assertCount(1, array_filter($allMail['messages'], fn (array $row): bool => $row['subject'] === $scheduledSubject));
        $this->assertSame($allMail['messages'], $mailbox->listing($context, 'all-mail', 1, '', $allMail['cursor'])['messages']);
        $client->connect();
        $orderedSubjects = [];
        for ($index = 0; $index < 28; $index++) {
            $orderedSubject = 'Ordering '.Str::uuid();
            $orderedSubjects[] = $orderedSubject;
            $orderedEmail = (new Email)->from('sender@localhost')->to('fixture@localhost')->subject($orderedSubject)->text('Ordering test')->date(new \DateTimeImmutable('2027-01-01 +'.$index.' minutes'));
            $orderedEmail->getHeaders()->addIdHeader('Message-ID', Str::uuid().'@localhost');
            $client->getFolderByPath('INBOX')->appendMessage($orderedEmail->toString(), ['\\Flagged']);
        }
        $client->disconnect();
        $firstOrdered = $mailbox->listing($context, 'inbox', 1);
        $secondOrdered = $mailbox->listing($context, 'inbox', 2);
        $this->assertSame($orderedSubjects[27], $firstOrdered['messages'][0]['subject']);
        $this->assertSame($orderedSubjects[3], $firstOrdered['messages'][24]['subject']);
        $this->assertSame($orderedSubjects[2], $secondOrdered['messages'][0]['subject']);
        $starredOrdered = $mailbox->listing($context, 'starred', 1);
        $this->assertSame($orderedSubjects[27], $starredOrdered['messages'][0]['subject']);
        $orderedAll = $mailbox->listing($context, 'all-mail');
        $this->assertSame($orderedSubjects[27], $orderedAll['messages'][0]['subject']);
        $orderedAllSecond = $mailbox->listing($context, 'all-mail', 2, '', $orderedAll['cursor']);
        $this->assertSame($orderedSubjects[2], $orderedAllSecond['messages'][0]['subject']);
        $snoozeService = app(SnoozeMailbox::class);
        $snoozed = $snoozeService->sleep($context, $mimeMessage['id'], now()->subMinute(), $mailbox);
        $this->assertSame('sleeping', $snoozed->state);
        $this->assertNotContains($mimeSubject, array_column($mailbox->listing($context, 'inbox')['messages'], 'subject'));
        $this->artisan('kmail:wake-snoozed')->assertSuccessful();
        $this->assertSame('awake', $snoozed->fresh()->state);
        $this->assertContains($mimeSubject, array_column($mailbox->listing($context, 'inbox')['messages'], 'subject'));
    }
}
