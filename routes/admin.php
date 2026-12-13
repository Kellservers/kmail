<?php

use App\Http\Controllers\Admin\NotificationSettingsController;
use App\Http\Controllers\Admin\ServerSettingsController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Middleware\EnsureWebmailInstalled;
use App\Http\Middleware\WebmailRequestContext;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware([EnsureWebmailInstalled::class, WebmailRequestContext::class])->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [SessionController::class, 'create'])->name('login');
        Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:20,1');
    });
    Route::middleware('auth:admin')->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.settings.edit'))->name('home');
        Route::get('/settings', [ServerSettingsController::class, 'edit'])->name('settings.edit');
        Route::post('/settings', [ServerSettingsController::class, 'update'])->middleware('throttle:20,1')->name('settings.update');
        Route::post('/settings/notifications', [NotificationSettingsController::class, 'update'])->middleware('throttle:10,1')->name('notifications.update');
        Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    });
});
