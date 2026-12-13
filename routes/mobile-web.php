<?php

use App\Http\Controllers\Mobile\AuthorizationController;
use App\Http\Controllers\Mobile\DeviceController;
use App\Http\Middleware\EnsureMailboxSession;
use App\Http\Middleware\EnsureMobileOAuthReady;
use App\Http\Middleware\EnsureWebmailInstalled;
use App\Http\Middleware\WebmailRequestContext;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:web', EnsureWebmailInstalled::class, EnsureMailboxSession::class, WebmailRequestContext::class])->group(function (): void {
    Route::get('/oauth/authorize', [AuthorizationController::class, 'create'])->middleware([EnsureMobileOAuthReady::class, 'throttle:30,1'])->name('mobile.oauth.authorize');
    Route::post('/oauth/authorize', [AuthorizationController::class, 'store'])->middleware([EnsureMobileOAuthReady::class, 'throttle:10,1'])->name('mobile.oauth.approve');
    Route::get('/mail/security/mobile-devices', [DeviceController::class, 'index'])->name('mail.mobile-devices.index');
    Route::delete('/mail/security/mobile-devices/{device}', [DeviceController::class, 'destroy'])->middleware('throttle:20,1')->name('mail.mobile-devices.destroy');
});
