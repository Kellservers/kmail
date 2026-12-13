<?php

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    return redirect()->route(auth('web')->check() ? 'mail.inbox' : 'mail.sign-in');
});

require __DIR__.'/auth.php';

require __DIR__.'/mail.php';

if (app()->environment('local', 'testing')) {
    Route::view('/design-system', 'design-system')->name('design-system');
    Route::get('/design-system/{screen}', function (string $screen) {
        abort_unless(in_array($screen, ['compose_email_full_screen_composer', 'compose_email_floating_undo_send', 'webmail_inbox_vertical_split', 'mobile_inbox_dark_mode', 'webmail_login', 'advanced_email_search_results', 'installation_wizard_step_4_mail_server', 'mailbox_settings'], true), 404);

        return view('designs.'.$screen);
    })->name('design-system.screen');
}

require __DIR__.'/install.php';

require __DIR__.'/admin.php';

require __DIR__.'/mobile-web.php';
