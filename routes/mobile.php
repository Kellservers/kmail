<?php

use App\Http\Controllers\Mobile\AccountController;
use App\Http\Controllers\Mobile\AppAssociationController;
use App\Http\Controllers\Mobile\CallbackController;
use App\Http\Controllers\Mobile\DeviceController;
use App\Http\Controllers\Mobile\DiscoveryController;
use App\Http\Controllers\Mobile\PushRegistrationController;
use App\Http\Controllers\Mobile\PushRelayController;
use App\Http\Controllers\Mobile\RevocationController;
use App\Http\Controllers\Mobile\TokenController;
use App\Http\Controllers\Webmail\AccountCapabilityController;
use App\Http\Controllers\Webmail\BackgroundAccessController;
use App\Http\Controllers\Webmail\ContactController;
use App\Http\Controllers\Webmail\DeliveryRecoveryController;
use App\Http\Controllers\Webmail\DraftAttachmentController;
use App\Http\Controllers\Webmail\DraftController;
use App\Http\Controllers\Webmail\FolderController;
use App\Http\Controllers\Webmail\IdentityController;
use App\Http\Controllers\Webmail\LabelController;
use App\Http\Controllers\Webmail\MessageController;
use App\Http\Controllers\Webmail\MoveRecoveryController;
use App\Http\Controllers\Webmail\PreferenceController;
use App\Http\Controllers\Webmail\RemoteDraftController;
use App\Http\Controllers\Webmail\ScheduledDraftController;
use App\Http\Controllers\Webmail\SelectionController;
use App\Http\Controllers\Webmail\SendDraftController;
use App\Http\Controllers\Webmail\SignatureController;
use App\Http\Controllers\Webmail\SnoozeController;
use App\Http\Controllers\Webmail\TemplateController;
use App\Http\Middleware\AuthenticateMobileGrant;
use App\Http\Middleware\EnsureMobileOAuthReady;
use App\Http\Middleware\EnsureWebmailInstalled;
use App\Http\Middleware\WebmailRequestContext;
use Illuminate\Support\Facades\Route;

Route::get('/oauth/{platform}/callback', [CallbackController::class, 'show'])->whereIn('platform', ['ios', 'android'])->name('mobile.oauth.callback');
Route::get('/.well-known/assetlinks.json', [AppAssociationController::class, 'android'])->name('mobile.association.android');
Route::get('/.well-known/apple-app-site-association', [AppAssociationController::class, 'ios'])->name('mobile.association.ios');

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
                Route::get('/capabilities', AccountCapabilityController::class)->name('workspace.get.capabilities');
                Route::get('/preferences', [AccountController::class, 'preferences'])->name('workspace.get.preferences');
                Route::get('/activity/{section}', [AccountController::class, 'activity'])->name('workspace.get.activity.section');
                Route::get('/labels', [LabelController::class, 'index'])->name('workspace.get.labels');
                Route::get('/templates', [TemplateController::class, 'index'])->name('workspace.get.templates');
                Route::get('/templates/{template}', [TemplateController::class, 'show'])->name('workspace.get.templates.template');
                Route::get('/background-access', [BackgroundAccessController::class, 'show'])->name('workspace.get.background-access');
                Route::get('/messages/{message}/conversation', [MessageController::class, 'conversation'])->name('workspace.get.messages.message.conversation');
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
                Route::put('/signature', [SignatureController::class, 'update'])->name('workspace.put.signature');
                Route::put('/preferences', [PreferenceController::class, 'update'])->name('workspace.put.preferences');
                Route::put('/folder-mapping', [FolderController::class, 'update'])->name('workspace.put.folder-mapping');
                Route::put('/background-access', [BackgroundAccessController::class, 'update'])->name('workspace.put.background-access');
                Route::post('/identities', [IdentityController::class, 'store'])->name('workspace.post.identities');
                Route::patch('/identities/{identity}', [IdentityController::class, 'update'])->name('workspace.patch.identities.identity');
                Route::delete('/identities/{identity}', [IdentityController::class, 'destroy'])->name('workspace.delete.identities.identity');
                Route::post('/labels', [LabelController::class, 'store'])->name('workspace.post.labels');
                Route::patch('/labels/{label}', [LabelController::class, 'update'])->name('workspace.patch.labels.label');
                Route::delete('/labels/{label}', [LabelController::class, 'destroy'])->name('workspace.delete.labels.label');
                Route::post('/labels/{label}/messages', [LabelController::class, 'apply'])->name('workspace.post.labels.label.messages');
                Route::post('/templates', [TemplateController::class, 'store'])->name('workspace.post.templates');
                Route::patch('/templates/{template}', [TemplateController::class, 'update'])->name('workspace.patch.templates.template');
                Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->name('workspace.delete.templates.template');
                Route::post('/selections', [SelectionController::class, 'store'])->name('workspace.post.selections');
                Route::post('/selections/{token}/batch', [SelectionController::class, 'batch'])->name('workspace.post.selections.token.batch');
                Route::post('/messages/{message}/draft', [MessageController::class, 'draftFromMessage'])->name('workspace.post.messages.message.draft');
                Route::post('/messages/{message}/snooze', [SnoozeController::class, 'store'])->name('workspace.post.messages.message.snooze');
                Route::post('/snoozed/{snoozed}/wake', [SnoozeController::class, 'update'])->name('workspace.post.snoozed.snoozed.wake');
                Route::post('/drafts/{draft}/sync', [RemoteDraftController::class, 'store'])->name('workspace.post.drafts.draft.sync');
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
            Route::middleware(AuthenticateMobileGrant::class.':mail:send')->group(function (): void {
                Route::post('/drafts/{draft}/schedule', [ScheduledDraftController::class, 'store'])->name('workspace.post.drafts.draft.schedule');
                Route::patch('/scheduled/{operation}', [ScheduledDraftController::class, 'update'])->name('workspace.patch.scheduled.operation');
            });
            Route::post('/deliveries/{delivery}/recovery', [DeliveryRecoveryController::class, 'update'])->middleware(AuthenticateMobileGrant::class.':mail:send')->name('deliveries.recovery');
            Route::post('/drafts/{draft}/send', SendDraftController::class)->middleware([AuthenticateMobileGrant::class.':mail:send', 'throttle:20,1'])->name('drafts.send');
            Route::middleware(AuthenticateMobileGrant::class.':contacts:read')->group(function (): void {
                Route::get('/contacts/export', [ContactController::class, 'export'])->name('workspace.get.contacts.export');
                Route::get('/contact-groups', [ContactController::class, 'groups'])->name('workspace.get.contact-groups');
            });
            Route::middleware(AuthenticateMobileGrant::class.':contacts:write')->group(function (): void {
                Route::post('/contacts/import', [ContactController::class, 'import'])->name('workspace.post.contacts.import');
                Route::post('/contact-groups', [ContactController::class, 'saveGroup'])->name('workspace.post.contact-groups');
                Route::delete('/contact-groups/{group}', [ContactController::class, 'deleteGroup'])->name('workspace.delete.contact-groups.group');
            });
            Route::get('/contacts', [ContactController::class, 'index'])->middleware(AuthenticateMobileGrant::class.':contacts:read')->name('contacts.index');
            Route::middleware(AuthenticateMobileGrant::class.':contacts:write')->group(function (): void {
                Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
                Route::patch('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
                Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
            });
        });
    });
});

Route::prefix('api/push/v1')->name('push-relay.')->middleware('throttle:600,1')->group(function (): void {
    Route::get('/health', [PushRelayController::class, 'health'])->name('health');
    Route::put('/registrations', [PushRelayController::class, 'update'])->name('register');
    Route::delete('/registrations', [PushRelayController::class, 'destroy'])->name('unregister');
    Route::post('/messages', [PushRelayController::class, 'store'])->name('send');
});
