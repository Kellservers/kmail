<?php

namespace Tests\Feature\Webmail;

use App\Application\Identity\ServerIdentity;
use App\Models\Contact;
use App\Models\MailAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContactsAndPreferencesTest extends TestCase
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

    public function test_contacts_groups_and_recipient_search_are_private_and_persistent(): void
    {
        $account = $this->mailbox();
        $base = '/mail/accounts/'.$account->id;
        $contact = $this->postJson($base.'/contacts', ['name' => 'Ada', 'emails' => ['ada@example.test']])->assertOk()->json('data.id');
        $this->getJson($base.'/contacts?q=ada')->assertOk()->assertJsonPath('data.0.emails.0', 'ada@example.test');
        $group = $this->postJson($base.'/contact-groups', ['name' => 'Team', 'contacts' => [$contact]])->assertOk()->json('data.id');
        $this->getJson($base.'/contact-groups')->assertOk()->assertJsonPath('data.0.contacts.0', $contact);
        $foreign = Contact::factory()->create();
        $this->patchJson($base.'/contacts/'.$foreign->id, ['name' => 'No', 'emails' => ['no@example.test']])->assertNotFound();
        $this->postJson($base.'/contact-groups', ['id' => $group, 'name' => 'Team', 'contacts' => [$foreign->id]])->assertUnprocessable();
        $this->deleteJson($base.'/contacts/'.$contact, ['confirmed' => true])->assertOk();
        $this->getJson($base.'/contact-groups')->assertJsonCount(0, 'data.0.contacts');
        $this->deleteJson($base.'/contact-groups/'.$group, ['confirmed' => true])->assertOk();
    }

    public function test_csv_import_validates_all_rows_before_writing_and_export_escapes_formulas(): void
    {
        $account = $this->mailbox();
        $base = '/mail/accounts/'.$account->id;
        $bad = UploadedFile::fake()->createWithContent('bad.csv', "name,email\nAda,ada@example.test\nBad,not-an-email");
        $this->postJson($base.'/contacts/import', ['file' => $bad])->assertUnprocessable();
        $this->assertDatabaseCount('contacts', 0);
        $file = UploadedFile::fake()->createWithContent('good.csv', "name,email\n=FORMULA,ada@example.test");
        $this->postJson($base.'/contacts/import', ['file' => $file])->assertOk();
        $this->get($base.'/contacts/export')->assertOk()->assertDownload('kmail-contacts.csv')->assertStreamedContent("name,email\n'=FORMULA,ada@example.test\n");
    }

    public function test_preferences_validate_and_are_scoped_to_the_account(): void
    {
        $account = $this->mailbox();
        $data = ['timezone' => 'Africa/Lagos', 'page_size' => 50, 'keyboard' => true, 'html' => true];
        $this->putJson('/mail/accounts/'.$account->id.'/preferences', $data)->assertOk();
        $this->getJson('/mail/settings')->assertJsonPath('page.preferences.timezone', 'Africa/Lagos')->assertJsonPath('page.preferences.page_size', 50);
        $this->putJson('/mail/accounts/'.$account->id.'/preferences', [...$data, 'page_size' => 999])->assertUnprocessable();
        $this->putJson('/mail/accounts/'.MailAccount::factory()->create()->id.'/preferences', $data)->assertNotFound();
    }

    public function test_mailbox_link_requires_authentication_and_switches_the_entire_principal(): void
    {
        $account = $this->mailbox();
        $owner = $account->user;
        $this->acceptRemoteMailbox('linked@example.test');
        $this->postJson('/mail/accounts/'.$account->id.'/linked', ['email' => 'linked@example.test', 'password' => 'verified-password'])->assertOk();
        $this->assertAuthenticatedAs($owner);
        $linked = MailAccount::query()->where('remote_login', 'linked@example.test')->firstOrFail();
        $this->getJson('/mail/accounts/'.$account->id.'/linked')->assertJsonCount(2, 'data');
        $this->postJson('/mail/accounts/'.$account->id.'/linked/'.MailAccount::factory()->create()->id.'/switch')->assertNotFound();
        $this->postJson('/mail/accounts/'.$account->id.'/linked/'.$linked->id.'/switch')->assertOk();
        $this->assertAuthenticatedAs($linked->user);
        $this->getJson('/mail/accounts/'.$account->id.'/contacts')->assertNotFound();
        $this->post('/mail/sign-out')->assertSessionMissing('webmail');
    }
}
