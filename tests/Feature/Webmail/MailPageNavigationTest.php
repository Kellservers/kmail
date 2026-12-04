<?php

namespace Tests\Feature\Webmail;

use App\Application\Identity\ServerIdentity;
use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailPageNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_sidebar_destination_has_html_and_ajax_pages(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint()]);

        foreach (config('mailpages') as $key => $page) {
            $url = '/mail/'.$page['path'];
            $this->get($url)->assertOk()->assertViewIs('mail.inbox')->assertSee('mailComposer(', false);
            $this->getJson($url)->assertOk()->assertJsonPath('page.key', $key)->assertJsonPath('page.title', $page['title']);
        }
    }

    public function test_guests_cannot_load_mail_pages_or_ajax_fragments(): void
    {
        $this->get('/mail/sent')->assertRedirect(route('mail.sign-in'));
        $this->getJson('/mail/sent')->assertUnauthorized();
        $this->get('/mail/unknown')->assertNotFound();
    }

    public function test_sidebar_links_use_real_urls_and_draft_lists_are_account_scoped(): void
    {
        $account = MailAccount::factory()->create();
        $account->drafts()->create(['content' => ['subject' => 'Owned draft'], 'revision' => 1]);
        $other = MailAccount::factory()->create();
        $other->drafts()->create(['content' => ['subject' => 'Private foreign draft'], 'revision' => 1]);
        $this->actingAs($account->user)->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint(), 'webmail.account_id' => $account->id]);

        $this->get('/mail/inbox')->assertOk()->assertSee('href="'.route('mail.sent').'"', false)
            ->assertSee('href="'.route('mail.contacts').'"', false)->assertDontSee('href="#sent"', false);
        $this->getJson('/mail/drafts')->assertOk()->assertSee('Owned draft')->assertDontSee('Private foreign draft');
    }
}
