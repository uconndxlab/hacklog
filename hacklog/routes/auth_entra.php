<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Entra Authentication Routes
|--------------------------------------------------------------------------
|
| These routes are loaded when AUTH_DRIVER=entra is set in the .env file.
| They provide Microsoft Entra ID (OIDC) authentication via Socialite.
|
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::get('/entra/redirect', [AuthController::class, 'redirect'])->name('entra.redirect');
    Route::get('/signin-oidc', [AuthController::class, 'callback'])->name('entra.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
