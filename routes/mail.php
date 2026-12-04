<?php

use App\Http\Controllers\Webmail\AccountCapabilityController;
use App\Http\Controllers\Webmail\AccountController;
use App\Http\Controllers\Webmail\DraftAttachmentController;
use App\Http\Controllers\Webmail\DraftController;
use App\Http\Controllers\Webmail\DeliveryRecoveryController;
use App\Http\Controllers\Webmail\ContactController;
use App\Http\Controllers\Webmail\BackgroundAccessController;
use App\Http\Controllers\Webmail\ScheduledDraftController;
use App\Http\Controllers\Webmail\FolderController;
use App\Http\Controllers\Webmail\MailPageController;
use App\Http\Controllers\Webmail\LabelController;
use App\Http\Controllers\Webmail\LinkedAccountController;
use App\Http\Controllers\Webmail\MessageController;
use App\Http\Controllers\Webmail\MoveRecoveryController;
use App\Http\Controllers\Webmail\QuotaController;
use App\Http\Controllers\Webmail\PreferenceController;
use App\Http\Controllers\Webmail\SendDraftController;
use App\Http\Controllers\Webmail\SignatureController;
use App\Http\Middleware\EnsureMailboxSession;
use App\Http\Middleware\EnsureWebmailInstalled;
use App\Http\Middleware\WebmailRequestContext;
use Illuminate\Support\Facades\Route;

Route::prefix('mail')->name('mail.')->group(function (): void {
    Route::get('/label/{label}', MailPageController::class)->defaults('page', 'label')->middleware(['auth:web', EnsureMailboxSession::class])->name('label');
    Route::get('/folder/{folder}', MailPageController::class)->defaults('page', 'folder')->middleware(['auth:web', EnsureMailboxSession::class])->name('folder');
    foreach (config('mailpages') as $page => $definition) {
        Route::get('/'.$definition['path'], MailPageController::class)
            ->defaults('page', $page)->middleware(['auth:web', EnsureMailboxSession::class])->name($page);
    }

    Route::middleware([WebmailRequestContext::class, 'auth:web', EnsureWebmailInstalled::class, EnsureMailboxSession::class])->group(function (): void {
        Route::get('/accounts/{account}/move-recovery', [MoveRecoveryController::class, 'index'])->name('moves.recovery');
        Route::post('/accounts/{account}/move-recovery/{operation}', [MoveRecoveryController::class, 'update'])->middleware('throttle:30,1')->name('moves.inspect');
        Route::get('/accounts/{account}/signature', [SignatureController::class, 'show'])->name('signature.show');
        Route::put('/accounts/{account}/signature', [SignatureController::class, 'update'])->middleware('throttle:30,1')->name('signature.update');
        Route::post('/accounts/{account}/folder-actions', [FolderController::class, 'manage'])->middleware('throttle:30,1')->name('folders.manage');
        Route::get('/accounts/{account}/folders', [FolderController::class, 'index'])->middleware('throttle:60,1')->name('folders.index');
        Route::put('/accounts/{account}/folder-mapping', [FolderController::class, 'update'])->middleware('throttle:30,1')->name('folders.mapping');
        Route::get('/accounts/{account}/contacts', [ContactController::class, 'index'])->name('contacts.index');
        Route::get('/accounts/{account}/contacts/export', [ContactController::class, 'export'])->name('contacts.export');
        Route::post('/accounts/{account}/contacts/import', [ContactController::class, 'import'])->middleware('throttle:10,1')->name('contacts.import');
        Route::post('/accounts/{account}/contacts', [ContactController::class, 'store'])->middleware('throttle:60,1')->name('contacts.store');
        Route::patch('/accounts/{account}/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
        Route::delete('/accounts/{account}/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
        Route::get('/accounts/{account}/contact-groups', [ContactController::class, 'groups'])->name('contact-groups.index');
        Route::post('/accounts/{account}/contact-groups', [ContactController::class, 'saveGroup'])->name('contact-groups.store');
        Route::delete('/accounts/{account}/contact-groups/{group}', [ContactController::class, 'deleteGroup'])->name('contact-groups.destroy');
        Route::get('/accounts/{account}/linked', [LinkedAccountController::class, 'index'])->name('linked.index');
        Route::post('/accounts/{account}/linked', [LinkedAccountController::class, 'store'])->middleware('throttle:5,1')->name('linked.store');
        Route::post('/accounts/{account}/linked/{target}/switch', [LinkedAccountController::class, 'switch'])->middleware('throttle:30,1')->name('linked.switch');
        Route::delete('/accounts/{account}/linked/{target}', [LinkedAccountController::class, 'destroy'])->name('linked.destroy');
        Route::get('/accounts/{account}/background-access', [BackgroundAccessController::class, 'show'])->name('background.show');
        Route::put('/accounts/{account}/background-access', [BackgroundAccessController::class, 'update'])->name('background.update');
        Route::post('/accounts/{account}/drafts/{draft}/schedule', [ScheduledDraftController::class, 'store'])->name('drafts.schedule');
        Route::patch('/accounts/{account}/scheduled/{operation}', [ScheduledDraftController::class, 'update'])->name('scheduled.update');
        Route::post('/accounts/{account}/deliveries/{delivery}/recovery', [DeliveryRecoveryController::class, 'update'])->middleware('throttle:30,1')->name('deliveries.recovery');
        Route::get('/accounts/{account}/labels', [LabelController::class, 'index'])->name('labels.index');
        Route::post('/accounts/{account}/labels', [LabelController::class, 'store'])->middleware('throttle:60,1')->name('labels.store');
        Route::patch('/accounts/{account}/labels/{label}', [LabelController::class, 'update'])->middleware('throttle:60,1')->name('labels.update');
        Route::delete('/accounts/{account}/labels/{label}', [LabelController::class, 'destroy'])->middleware('throttle:60,1')->name('labels.destroy');
        Route::post('/accounts/{account}/labels/{label}/messages', [LabelController::class, 'apply'])->middleware('throttle:60,1')->name('labels.apply');
        Route::put('/accounts/{account}/preferences', [PreferenceController::class, 'update'])->name('preferences.update');
        Route::get('/accounts/{account}/quota', QuotaController::class)->middleware('throttle:60,1')->name('quota');
        Route::get('/accounts/{account}/unread', [MessageController::class, 'unread'])->name('unread');
        Route::get('/accounts/{account}/messages', [MessageController::class, 'index'])->name('messages.index');
        Route::delete('/accounts/{account}/messages/{message}', [MessageController::class, 'destroy'])->middleware('throttle:60,1')->name('messages.destroy');
        Route::post('/accounts/{account}/messages/{message}/move', [MessageController::class, 'move'])->middleware('throttle:60,1')->name('messages.move');
        Route::patch('/accounts/{account}/messages/{message}/star', [MessageController::class, 'star'])->middleware('throttle:120,1')->name('messages.star');
        Route::post('/accounts/{account}/messages/{message}/read', [MessageController::class, 'markRead'])->middleware('throttle:120,1')->name('messages.read');
        Route::get('/accounts/{account}/messages/{message}/parts/{part}', [MessageController::class, 'download'])->where('part', '[0-9.]+|source')->middleware('throttle:60,1')->name('messages.download');
        Route::get('/accounts/{account}/messages/{message}/print', [MessageController::class, 'print'])->name('messages.print');
        Route::get('/accounts/{account}/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
        Route::get('/accounts/{account}/drafts/{draft}', [DraftController::class, 'show'])->name('drafts.show');
        Route::post('/accounts/{account}/drafts/{draft}/send', SendDraftController::class)->middleware('throttle:10,1')->name('drafts.send');
        Route::post('/accounts/{account}/drafts', [DraftController::class, 'store'])->middleware('throttle:60,1')->name('drafts.store');
        Route::patch('/accounts/{account}/drafts/{draft}', [DraftController::class, 'update'])->middleware('throttle:120,1')->name('drafts.update');
        Route::post('/accounts/{account}/drafts/{draft}/attachments', [DraftAttachmentController::class, 'store'])->middleware('throttle:30,1')->name('drafts.attachments.store');
        Route::delete('/accounts/{account}/drafts/{draft}/attachments/{attachment}', [DraftAttachmentController::class, 'destroy'])->name('drafts.attachments.destroy');
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/{account}/capabilities', AccountCapabilityController::class)->name('accounts.capabilities');
    });
});
