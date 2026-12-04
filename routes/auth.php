<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::prefix('mail')->name('mail.')->group(function (): void {
    Route::middleware('guest:web')->group(function (): void {
        Route::get('/sign-in', [AuthenticatedSessionController::class, 'create'])->name('sign-in');
        Route::post('/sign-in', [AuthenticatedSessionController::class, 'store'])->name('sign-in.store');
    });
    Route::post('/sign-out', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth:web')->name('sign-out');
});
