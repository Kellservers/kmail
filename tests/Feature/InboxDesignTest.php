<?php

namespace Tests\Feature;

use App\Application\Identity\ServerIdentity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboxDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_restores_the_supplied_three_pane_design_and_ajax_account_actions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint()])
            ->get('/mail/inbox')->assertOk()->assertDontSee('Q4 Dovecot TLS Rotation')
            ->assertSee('Drop files here or click to attach')->assertDontSee('Q4_Relay_Audit.pdf')
            ->assertSee('data-inbox-action="compose"', false)
            ->assertSee("moveMessages(page === 'spam' ? 'inbox' : 'spam')")
            ->assertSee("page === 'spam' ? 'Move to Inbox' : 'Report spam'")
            ->assertSee('data-sidebar-navigation', false)->assertSee('data-sidebar-footer', false)
            ->assertSee('h-dvh overflow-hidden', false)->assertSee('km-scrollbar-hidden min-h-0', false)
            ->assertSee('action="'.route('mail.sign-out').'"', false)->assertSee('submitForm($event)', false)
            ->assertSee($user->email)->assertDontSee('alex@northstar.io');
    }
}
