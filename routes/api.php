<?php

use Illuminate\Support\Facades\Route;

Route::group([], base_path('routes/api/public.php'));
Route::group([], base_path('routes/api/user.php'));
Route::prefix('admin')->name('admin.')->group(base_path('routes/api/admin.php'));
