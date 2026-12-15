<?php

use Illuminate\Support\Facades\Route;

Route::group([], base_path('routes/api/public.php'));
Route::middleware('user')->group(base_path('routes/api/user.php'));
Route::middleware('admin')->prefix('admin')->name('admin.')->group(base_path('routes/api/admin.php'));
