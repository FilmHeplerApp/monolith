<?php

use App\Interfaces\Http\Controllers\System\PingController;
use Illuminate\Support\Facades\Route;

Route::get('ping', PingController::class)->name('system.ping');
