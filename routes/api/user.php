<?php

use App\Interfaces\Http\Controllers\Auth\ListSessionsController;
use App\Interfaces\Http\Controllers\Auth\LogoutAllController;
use App\Interfaces\Http\Controllers\Auth\LogoutController;
use App\Interfaces\Http\Controllers\Auth\RevokeSessionController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('logout', LogoutController::class)->name('logout');
    Route::post('logout-all', LogoutAllController::class)->name('logout_all');
    Route::get('sessions', ListSessionsController::class)->name('sessions.index');
    Route::delete('sessions/{session}', RevokeSessionController::class)->name('sessions.destroy');
});
