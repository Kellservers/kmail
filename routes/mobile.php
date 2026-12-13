<?php

use App\Http\Controllers\Mobile\AccountController;
use App\Http\Controllers\Mobile\CallbackController;
use App\Http\Controllers\Mobile\DeviceController;
use App\Http\Controllers\Mobile\DiscoveryController;
use App\Http\Controllers\Mobile\PushRegistrationController;
use App\Http\Controllers\Mobile\RevocationController;
use App\Http\Controllers\Mobile\TokenController;
use App\Http\Controllers\Webmail\ContactController;
use App\Http\Controllers\Webmail\DeliveryRecoveryController;
use App\Http\Controllers\Webmail\DraftAttachmentController;
use App\Http\Controllers\Webmail\DraftController;
use App\Http\Controllers\Webmail\FolderController;
use App\Http\Controllers\Webmail\IdentityController;
use App\Http\Controllers\Webmail\MessageController;
use App\Http\Controllers\Webmail\MoveRecoveryController;
use App\Http\Controllers\Webmail\SendDraftController;
use App\Http\Controllers\Webmail\SignatureController;
use App\Http\Middleware\AuthenticateMobileGrant;
use App\Http\Middleware\EnsureMobileOAuthReady;
use App\Http\Middleware\EnsureWebmailInstalled;
use App\Http\Middleware\WebmailRequestContext;
use Illuminate\Support\Facades\Route;

Route::get('/oauth/{platform}/callback', [CallbackController::class, 'show'])->whereIn('platform', ['ios', 'android'])->name('mobile.oauth.callback');

Route::middleware([EnsureWebmailInstalled::class, WebmailRequestContext::class])->group(function (): void {
    Route::get('/.well-known/kmail-configuration', [DiscoveryController::class, 'show'])->middleware('throttle:60,1')->name('mobile.discovery');
    Route::get('/.well-known/oauth-authorization-server', [DiscoveryController::class, 'authorizationServer'])->middleware('throttle:60,1')->name('mobile.oauth.metadata');
    Route::post('/oauth/token', [TokenController::class, 'store'])->middleware([EnsureMobileOAuthReady::class, 'throttle:60,1'])->name('mobile.oauth.token');
    Route::post('/oauth/revoke', [RevocationController::class, 'store'])->middleware([EnsureMobileOAuthReady::class, 'throttle:30,1'])->name('mobile.oauth.revoke');

    Route::prefix('/api/mobile/v1')->name('mobile.')->middleware([EnsureMobileOAuthReady::class, 'throttle:120,1'])->group(function (): void {
        Route::middleware(AuthenticateMobileGrant::class.':account:read')->group(function (): void {
            Route::get('/devices/current/push', [PushRegistrationController::class, 'show'])->name('push.show');
            Route::put('/devices/current/push', [PushRegistrationController::class, 'update'])->name('push.update');
            Route::delete('/devices/current/push', [PushRegistrationController::class, 'destroy'])->name('push.destroy');
            Route::get('/me', [AccountController::class, 'show'])->name('me');
            Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
            Route::get('/devices/current', [DeviceController::class, 'show'])->name('devices.current');
            Route::delete('/devices/current', [DeviceController::class, 'destroyCurrent'])->name('devices.revoke');
        });
        Route::prefix('accounts/{account}')->whereUuid('account')->group(function (): void {
            Route::middleware(AuthenticateMobileGrant::class.':mail:read')->group(function (): void {
                Route::get('/folders', [FolderController::class, 'index'])->name('folders.index');
                Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
                Route::get('/unread', [MessageController::class, 'unread'])->name('messages.unread-count');
                Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
                Route::get('/messages/{message}/parts/{part}', [MessageController::class, 'download'])->name('messages.parts');
                Route::get('/quota', [AccountController::class, 'quota'])->name('quota');
                Route::get('/identities', [IdentityController::class, 'index'])->name('identities.index');
                Route::get('/signature', [SignatureController::class, 'show'])->name('signature.show');
            });
            Route::middleware(AuthenticateMobileGrant::class.':mail:write')->group(function (): void {
                Route::get('/move-recovery', [MoveRecoveryController::class, 'index'])->name('moves.recovery');
                Route::post('/move-recovery/{operation}', [MoveRecoveryController::class, 'update'])->name('moves.inspect');
                Route::post('/folder-actions', [FolderController::class, 'manage'])->name('folders.manage');
                Route::post('/messages/{message}/read', [MessageController::class, 'markRead'])->name('messages.read');
                Route::post('/messages/{message}/unread', [MessageController::class, 'markUnread'])->name('messages.unread');
                Route::patch('/messages/{message}/star', [MessageController::class, 'star'])->name('messages.star');
                Route::patch('/messages/{message}/important', [MessageController::class, 'important'])->name('messages.important');
                Route::post('/messages/{message}/move', [MessageController::class, 'move'])->name('messages.move');
                Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
                Route::get('/drafts', [DraftController::class, 'index'])->name('drafts.index');
                Route::post('/drafts', [DraftController::class, 'store'])->name('drafts.store');
                Route::get('/drafts/{draft}', [DraftController::class, 'show'])->name('drafts.show');
                Route::put('/drafts/{draft}', [DraftController::class, 'update'])->name('drafts.update');
                Route::delete('/drafts/{draft}', [DraftController::class, 'destroy'])->name('drafts.destroy');
                Route::post('/drafts/{draft}/attachments', [DraftAttachmentController::class, 'store'])->name('drafts.attachments.store');
                Route::get('/drafts/{draft}/attachments/{attachment}/preview', [DraftAttachmentController::class, 'preview'])->name('drafts.attachments.preview');
                Route::delete('/drafts/{draft}/attachments/{attachment}', [DraftAttachmentController::class, 'destroy'])->name('drafts.attachments.destroy');
            });
            Route::post('/deliveries/{delivery}/recovery', [DeliveryRecoveryController::class, 'update'])->middleware(AuthenticateMobileGrant::class.':mail:send')->name('deliveries.recovery');
            Route::post('/drafts/{draft}/send', SendDraftController::class)->middleware([AuthenticateMobileGrant::class.':mail:send', 'throttle:20,1'])->name('drafts.send');
            Route::get('/contacts', [ContactController::class, 'index'])->middleware(AuthenticateMobileGrant::class.':contacts:read')->name('contacts.index');
            Route::middleware(AuthenticateMobileGrant::class.':contacts:write')->group(function (): void {
                Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
                Route::patch('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
                Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
            });
        });
    });
});
