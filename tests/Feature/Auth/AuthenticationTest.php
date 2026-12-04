<?php

namespace Tests\Feature\Auth;

use App\Application\Mail\LiveMailbox;
use App\Models\MailAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/mail/sign-in');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $this->acceptRemoteMailbox($user->email);

        $response = $this->post('/mail/sign-in', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('mail.inbox'));
    }

    public function test_quota_is_cached_at_login_and_replaced_at_the_next_login(): void
    {
        $email = 'quota@example.test';
        $this->acceptRemoteMailbox($email);
        $this->mock(LiveMailbox::class)->shouldReceive('quota')->once()->andReturn(['supported' => true, 'used_bytes' => 100, 'limit_bytes' => 1000, 'percent' => 10]);
        $response = $this->post('/mail/sign-in', ['email' => $email, 'password' => 'password']);
        $account = MailAccount::query()->sole();
        $response->assertSessionHas('webmail.quota.'.$account->id.'.used_bytes', 100);
        $this->getJson('/mail/accounts/'.$account->id.'/quota')->assertOk()->assertJsonPath('data.used_bytes', 100);
        $this->getJson('/mail/accounts/'.$account->id.'/quota')->assertOk()->assertJsonPath('data.used_bytes', 100);
        $this->post('/mail/sign-out');
        $this->acceptRemoteMailbox($email);
        $this->mock(LiveMailbox::class)->shouldReceive('quota')->once()->andReturn(['supported' => true, 'used_bytes' => 200, 'limit_bytes' => 1000, 'percent' => 20]);
        $this->post('/mail/sign-in', ['email' => $email, 'password' => 'password'])->assertSessionHas('webmail.quota.'.$account->id.'.used_bytes', 200);
    }

    public function test_quota_failure_does_not_block_login_or_trigger_background_retries(): void
    {
        $this->acceptRemoteMailbox('quota-failure@example.test');
        $this->mock(LiveMailbox::class)->shouldReceive('quota')->once()->andThrow(new \RuntimeException('Private transport detail'));
        $this->post('/mail/sign-in', ['email' => 'quota-failure@example.test', 'password' => 'password'])->assertRedirect(route('mail.inbox'));
        $this->assertAuthenticated();
        $account = MailAccount::query()->sole();
        $this->getJson('/mail/accounts/'.$account->id.'/quota')->assertOk()->assertJsonPath('data.supported', false)->assertDontSee('Private transport detail');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->rejectRemoteMailbox();

        $this->post('/mail/sign-in', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/mail/sign-out');

        $this->assertGuest();
        $response->assertRedirect(route('mail.sign-in'));
    }
}
