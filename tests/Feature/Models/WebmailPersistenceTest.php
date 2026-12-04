<?php

namespace Tests\Feature\Models;

use App\Application\Accounts\ResolveAccount;
use App\Models\AccountCredential;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Draft;
use App\Models\MailAccount;
use App\Models\MailFolder;
use App\Models\MailIdentity;
use App\Models\MessageReference;
use App\Models\OutboundMessage;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebmailPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_credentials_and_unsent_content_are_encrypted_and_hidden(): void
    {
        $credential = AccountCredential::factory()->create();
        $draft = Draft::factory()->create();
        $outbound = OutboundMessage::factory()->create();

        $this->assertNotSame('test-only-secret', $credential->getRawOriginal('secret'));
        $this->assertSame('test-only-secret', $credential->fresh()->secret);
        $this->assertArrayNotHasKey('secret', $credential->toArray());
        $this->assertStringNotContainsString('Draft body', $draft->getRawOriginal('content'));
        $this->assertSame('Draft body', $draft->fresh()->content['text']);
        $this->assertArrayNotHasKey('content', $draft->toArray());
        $this->assertArrayNotHasKey('snapshot', $outbound->toArray());
    }

    public function test_remote_usernames_that_differ_in_case_are_distinct_identities(): void
    {
        $first = MailAccount::factory()->create(['remote_login' => 'User@example.test']);
        $second = MailAccount::factory()->create(['remote_login' => 'user@example.test']);

        $this->assertNotSame($first->identity_hash, $second->identity_hash);
    }

    public function test_mailbox_ownership_cannot_be_changed_after_creation(): void
    {
        $account = MailAccount::factory()->create();
        $other = MailAccount::factory()->create();
        $account->user()->associate($other->user);

        $this->expectException(DomainException::class);
        $account->save();
    }

    public function test_account_resolution_hides_another_users_account(): void
    {
        $first = MailAccount::factory()->create();
        $second = MailAccount::factory()->create();

        $this->expectException(ModelNotFoundException::class);
        $this->app->make(ResolveAccount::class)->handle($first->user, $second->id);
    }

    public function test_database_rejects_a_message_reference_in_another_accounts_folder(): void
    {
        $folder = MailFolder::factory()->create();
        $other = MailAccount::factory()->create();

        $this->expectException(QueryException::class);
        MessageReference::factory()->create(['folder_id' => $folder->id, 'account_id' => $other->id]);
    }

    public function test_duplicate_send_idempotency_keys_are_rejected_within_an_account(): void
    {
        $message = OutboundMessage::factory()->create();

        $this->expectException(QueryException::class);
        OutboundMessage::factory()->for($message->account, 'account')->create(['idempotency_key' => $message->idempotency_key]);
    }

    public function test_contact_group_membership_cannot_cross_user_boundaries(): void
    {
        $group = ContactGroup::factory()->create();
        $contact = Contact::factory()->create();

        $this->expectException(QueryException::class);
        $group->contacts()->attach($contact, ['user_id' => $group->user_id]);
    }

    public function test_a_draft_cannot_use_another_accounts_sending_identity(): void
    {
        $identity = MailIdentity::factory()->create();
        $draft = Draft::factory()->create();
        $draft->identity()->associate($identity);

        $this->expectException(QueryException::class);
        $draft->save();
    }
}
