<?php

namespace Tests\Feature\Webmail;

use App\Application\Identity\ServerIdentity;
use App\Domain\Identity\AccountStatus;
use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function install(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('installation.lock', 'installed');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('installation.lock')]);
        $this->withSession(['webmail.server_policy' => ServerIdentity::policyFingerprint()]);
    }

    public function test_returns_401_without_a_session_even_without_an_accept_header(): void
    {
        $this->get('/mail/accounts')->assertUnauthorized();
    }

    public function test_returns_503_before_installation(): void
    {
        Storage::fake('local');
        config(['webmail.setup.lock_path' => Storage::disk('local')->path('missing.lock')]);

        $this->actingAs(User::factory()->create())->get('/mail/accounts')->assertServiceUnavailable();
    }

    public function test_lists_only_owned_connected_accounts_without_server_details(): void
    {
        $this->install();
        $user = User::factory()->create();
        $owned = MailAccount::factory()->for($user)->create();
        MailAccount::factory()->create();
        MailAccount::factory()->for($user)->create(['status' => AccountStatus::Disconnected]);

        $this->actingAs($user)->get('/mail/accounts')
            ->assertOk()->assertHeader('X-Request-ID')->assertHeader('Cache-Control', 'no-store, private')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0', ['id' => $owned->id, 'display_address' => $owned->display_address, 'display_name' => null, 'status' => 'connected'])
            ->assertJsonMissingPath('data.0.remote_login')->assertJsonMissingPath('data.0.profile_key');
    }

    public function test_returns_404_for_another_users_capabilities(): void
    {
        $this->install();
        $foreign = MailAccount::factory()->create();

        $this->actingAs(User::factory()->create())->get('/mail/accounts/'.$foreign->id.'/capabilities')->assertNotFound();
    }

    public function test_returns_403_for_a_disconnected_account(): void
    {
        $this->install();
        $account = MailAccount::factory()->create(['status' => AccountStatus::Disconnected]);

        $this->actingAs($account->user)->get('/mail/accounts/'.$account->id.'/capabilities')->assertForbidden();
    }

    public function test_reports_known_capabilities_and_disables_unimplemented_features(): void
    {
        $this->install();
        $account = MailAccount::factory()->create(['capabilities' => ['quota', 'unknown_extension']]);

        $this->actingAs($account->user)->get('/mail/accounts/'.$account->id.'/capabilities')
            ->assertOk()->assertJsonPath('data.capabilities', ['quota'])
            ->assertJsonPath('data.features.scheduled_send', false)
            ->assertJsonPath('data.features.filters', false);
    }
}
