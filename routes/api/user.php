<?php

use App\Interfaces\Http\Controllers\Auth\ListSessionsController;
use App\Interfaces\Http\Controllers\Auth\LogoutAllController;
use App\Interfaces\Http\Controllers\Auth\LogoutController;
use App\Interfaces\Http\Controllers\Auth\RevokeSessionController;
use App\Interfaces\Http\Controllers\Profile\ChangeMyEmailController;
use App\Interfaces\Http\Controllers\Profile\ChangeMyPasswordController;
use App\Interfaces\Http\Controllers\Profile\DeleteMyAvatarController;
use App\Interfaces\Http\Controllers\Profile\GetMyPreferencesController;
use App\Interfaces\Http\Controllers\Profile\GetMyProfileController;
use App\Interfaces\Http\Controllers\Profile\UpdateMyPreferencesController;
use App\Interfaces\Http\Controllers\Profile\UpdateMyProfileController;
use App\Interfaces\Http\Controllers\Profile\UploadMyAvatarController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('logout', LogoutController::class)->name('logout');
    Route::post('logout-all', LogoutAllController::class)->name('logout_all');
    Route::get('sessions', ListSessionsController::class)->name('sessions.index');
    Route::delete('sessions/{session}', RevokeSessionController::class)->name('sessions.destroy');
});

Route::prefix('me')->name('profile.')->group(function (): void {
    Route::get('/', GetMyProfileController::class)->name('show');
    Route::patch('/', UpdateMyProfileController::class)->name('update');
    Route::put('email', ChangeMyEmailController::class)->name('email.update');
    Route::put('password', ChangeMyPasswordController::class)->name('password.update');
    Route::post('avatar', UploadMyAvatarController::class)->name('avatar.store');
    Route::delete('avatar', DeleteMyAvatarController::class)->name('avatar.destroy');
    Route::get('preferences', GetMyPreferencesController::class)->name('preferences.show');
    Route::patch('preferences', UpdateMyPreferencesController::class)->name('preferences.update');
});
