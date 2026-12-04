<?php

namespace Tests\Feature;

use App\Application\Notifications\FlashNotifications;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ToastNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_notification_tones_are_rendered_by_the_shared_toast_layer(): void
    {
        $this->withSession(['success' => 'Saved successfully.', 'info' => 'Connection information.',
            'warning' => 'Check this setting.', 'error' => 'The operation failed.'])
            ->get('/mail/sign-in')->assertOk()->assertSee('data-toast-region', false)
            ->assertSee('Saved successfully.')->assertSee('Connection information.')
            ->assertSee('Check this setting.')->assertSee('The operation failed.');

        $notifications = app(FlashNotifications::class)->collect(session()->driver());
        $this->assertSame(['success', 'info', 'warning', 'error'], array_column($notifications, 'type'));
    }

    public function test_named_validation_errors_are_toasts_and_untrusted_messages_are_escaped(): void
    {
        $message = '<img src=x onerror=alert(1)>';
        Route::middleware('web')->post('/_test/toast-errors', fn () => redirect()->route('mail.sign-in')->withErrors(['host' => $message], 'settings'));

        $this->post('/_test/toast-errors')->assertRedirect(route('mail.sign-in'));
        $this->get('/mail/sign-in')->assertOk()->assertSee('onerror=alert(1)')
            ->assertSee('data-toast-region', false)->assertDontSee($message, false)
            ->assertDontSee('<div role="alert"', false);

    }

    public static function connectionResults(): array
    {
        return [
            'TCP failed' => [false, null, 'error'],
            'certificate failed' => [true, false, 'error'],
            'STARTTLS not checked' => [true, null, 'warning'],
            'TLS verified' => [true, true, 'success'],
        ];
    }

    #[DataProvider('connectionResults')]
    public function test_connection_reports_do_not_claim_unverified_tls_is_successful(bool $tcp, ?bool $tls, string $type): void
    {
        $this->withSession(['connection_results' => ['imap' => ['tcp' => $tcp, 'tls' => $tls, 'message' => 'Connection report.']]])
            ->get('/mail/sign-in')->assertOk()->assertSee('IMAP: Connection report.');

        $this->assertSame([['type' => $type, 'message' => 'IMAP: Connection report.']], app(FlashNotifications::class)->collect(session()->driver()));
    }

    public function test_ajax_redirect_notifications_appear_on_the_destination_only_once(): void
    {
        $user = User::factory()->create();
        $this->acceptRemoteMailbox($user->email);

        $this->withHeader('X-Kmail-Form', 'true')->postJson('/mail/sign-in', ['email' => $user->email, 'password' => 'mailbox-password'])
            ->assertOk()->assertSessionHas('success', 'Signed in successfully.');
        $this->get('/mail/inbox')->assertOk()->assertSee('Signed in successfully.');
        $this->get('/mail/inbox')->assertOk()->assertDontSee('Signed in successfully.');
    }
}
