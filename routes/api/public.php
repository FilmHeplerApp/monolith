<?php

use App\Interfaces\Http\Controllers\Auth\CompletePasswordResetController;
use App\Interfaces\Http\Controllers\Auth\LoginController;
use App\Interfaces\Http\Controllers\Auth\RefreshTokensController;
use App\Interfaces\Http\Controllers\Auth\RegisterController;
use App\Interfaces\Http\Controllers\Auth\RevokeRefreshTokenController;
use App\Interfaces\Http\Controllers\Auth\VerifySecretPhraseController;
use App\Interfaces\Http\Controllers\System\PingController;
use Illuminate\Support\Facades\Route;

Route::get('ping', PingController::class)->name('system.ping');

Route::prefix('auth')->name('auth.')->middleware('throttle:auth')->group(function (): void {
    Route::post('register', RegisterController::class)->name('register');
    Route::post('login', LoginController::class)->name('login');
    Route::post('refresh', RefreshTokensController::class)->name('refresh');
    Route::post('revoke', RevokeRefreshTokenController::class)->name('revoke');
    Route::post('password-reset/verify', VerifySecretPhraseController::class)->name('password_reset.verify');
    Route::post('password-reset/complete', CompletePasswordResetController::class)->name('password_reset.complete');
});
