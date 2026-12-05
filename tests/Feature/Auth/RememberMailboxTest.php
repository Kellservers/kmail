<?php

namespace Tests\Feature\Auth;

use App\Application\Identity\RememberMailbox;
use App\Application\Mail\LiveMailbox;
use App\Contracts\Credentials\MailboxAuthenticator;
use App\Domain\Identity\VerifiedMailbox;
use App\Domain\Mail\MailCapabilities;
use App\Exceptions\CredentialUnavailable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Tests\TestCase;

class RememberMailboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(LiveMailbox::class)->shouldReceive('quota')->andReturn(['supported' => false]);
    }

    public function test_remembered_browser_restores_a_lost_session_after_remote_verification(): void
    {
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->twice()
            ->andReturn(new VerifiedMailbox('default', 'remember@example.test', 'remember@example.test', new MailCapabilities));
        $this->post('/mail/sign-in', ['email' => 'remember@example.test', 'password' => 'private-password', 'remember' => true])->assertRedirect(route('mail.inbox'));
        $cookie = Cookie::queued(RememberMailbox::COOKIE);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $token = $cookie->getValue();
        $encrypted = Cache::get('kmail.remember.'.hash('sha256', $token));
        $this->assertIsString($encrypted);
        $this->assertStringNotContainsString('private-password', $encrypted);
        $this->app['session.store']->flush();
        Auth::forgetGuards();

        $this->withCookie(RememberMailbox::COOKIE, $token)->get('/mail/sign-in')->assertRedirect(route('mail.inbox'));

        $this->assertAuthenticated('web');
        $this->assertGuest('admin');
        $this->assertNotNull(session('webmail.account_id'));
        $this->assertNotNull(session('webmail.credentials.'.session('webmail.account_id')));
    }

    public function test_logout_revokes_remembered_browser_access(): void
    {
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()
            ->andReturn(new VerifiedMailbox('default', 'remember@example.test', 'remember@example.test', new MailCapabilities));
        $this->post('/mail/sign-in', ['email' => 'remember@example.test', 'password' => 'private-password', 'remember' => true]);
        $token = Cookie::queued(RememberMailbox::COOKIE)->getValue();

        $this->withCookie(RememberMailbox::COOKIE, $token)->post('/mail/sign-out')->assertRedirect(route('mail.sign-in'));

        $this->assertNull(Cache::get('kmail.remember.'.hash('sha256', $token)));
        Auth::forgetGuards();
        $this->get('/mail/sign-in')->assertOk()->assertSee('Remember me for 30 days');
        $this->assertGuest('web');
    }

    public function test_unchecked_remember_does_not_create_persistent_access(): void
    {
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()
            ->andReturn(new VerifiedMailbox('default', 'remember@example.test', 'remember@example.test', new MailCapabilities));

        $this->post('/mail/sign-in', ['email' => 'remember@example.test', 'password' => 'private-password'])->assertRedirect(route('mail.inbox'));

        $this->assertLessThan(now()->getTimestamp(), Cookie::queued(RememberMailbox::COOKIE)->getExpiresTime());
        $this->app['session.store']->flush();
        Auth::forgetGuards();
        $this->get('/mail/sign-in')->assertOk();
        $this->assertGuest('web');
    }

    public function test_expired_remember_tokens_do_not_restore_a_session(): void
    {
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()
            ->andReturn(new VerifiedMailbox('default', 'remember@example.test', 'remember@example.test', new MailCapabilities));
        $this->post('/mail/sign-in', ['email' => 'remember@example.test', 'password' => 'private-password', 'remember' => true]);
        $token = Cookie::queued(RememberMailbox::COOKIE)->getValue();
        $this->app['session.store']->flush();
        Auth::forgetGuards();
        $this->travel(31)->days();

        $this->withCookie(RememberMailbox::COOKIE, $token)->get('/mail/sign-in')->assertOk();

        $this->assertGuest('web');
    }

    public function test_rejected_saved_mailbox_password_revokes_remember_token(): void
    {
        $authenticator = $this->mock(MailboxAuthenticator::class);
        $authenticator->shouldReceive('authenticate')->once()
            ->andReturn(new VerifiedMailbox('default', 'remember@example.test', 'remember@example.test', new MailCapabilities));
        $authenticator->shouldReceive('authenticate')->once()->andThrow(new CredentialUnavailable);
        $this->post('/mail/sign-in', ['email' => 'remember@example.test', 'password' => 'private-password', 'remember' => true]);
        $token = Cookie::queued(RememberMailbox::COOKIE)->getValue();
        $this->app['session.store']->flush();
        Auth::forgetGuards();

        $this->withCookie(RememberMailbox::COOKIE, $token)->get('/mail/sign-in')->assertOk();

        $this->assertGuest('web');
        $this->assertNull(Cache::get('kmail.remember.'.hash('sha256', $token)));
    }

    public function test_server_policy_changes_invalidate_remembered_access(): void
    {
        $this->mock(MailboxAuthenticator::class)->shouldReceive('authenticate')->once()
            ->andReturn(new VerifiedMailbox('default', 'remember@example.test', 'remember@example.test', new MailCapabilities));
        $this->post('/mail/sign-in', ['email' => 'remember@example.test', 'password' => 'private-password', 'remember' => true]);
        $token = Cookie::queued(RememberMailbox::COOKIE)->getValue();
        $this->app['session.store']->flush();
        Auth::forgetGuards();
        config(['mailservers.profiles.default.imap.host' => 'changed.example.test']);

        $this->withCookie(RememberMailbox::COOKIE, $token)->get('/mail/sign-in')->assertOk();

        $this->assertGuest('web');
        $this->assertNull(Cache::get('kmail.remember.'.hash('sha256', $token)));
    }
}
