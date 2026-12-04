<?php

use App\Http\Controllers\Install\InstallationController;
use App\Http\Middleware\AuthorizeInstallation;
use Illuminate\Support\Facades\Route;

Route::middleware([AuthorizeInstallation::class, 'throttle:20,1'])->prefix('install')->name('install.')->group(function (): void {
    Route::get('/', [InstallationController::class, 'show'])->name('show');
    Route::post('/requirements', [InstallationController::class, 'requirements'])->name('requirements');
    Route::post('/database', [InstallationController::class, 'database'])->name('database');
    Route::post('/configure', [InstallationController::class, 'configure'])->name('configure');
    Route::post('/connections', [InstallationController::class, 'connections'])->name('connections');
    Route::get('/complete', [InstallationController::class, 'complete'])->name('complete');
    Route::post('/finalize', [InstallationController::class, 'finalize'])->name('finalize');
});
