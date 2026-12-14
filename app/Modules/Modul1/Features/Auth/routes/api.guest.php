<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider: ['api', 'throttle:api'], prefix api/v1, nama api.v1.m1.
// Route API v3 §4.1. Logout dan cabut token hanya butuh auth:sanctum (tanpa ability),
// supaya token yang hanya ber-ability modul2:* juga bisa mencabut dirinya sendiri.

use App\Modules\Modul1\Features\Auth\Http\Controllers\SessionController;
use App\Modules\Modul1\Features\Auth\Http\Controllers\TokenController;
use App\Shared\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    Route::middleware('throttle:login')->group(function () {
        Route::post('login', [SessionController::class, 'login'])->name('login');
        Route::post('tokens', [TokenController::class, 'store'])->name('tokens.store');
    });

    Route::middleware(['auth:sanctum', EnsureAccountIsActive::class])->group(function () {
        Route::post('logout', [SessionController::class, 'logout'])->name('logout');
        Route::delete('tokens/current', [TokenController::class, 'destroyCurrent'])->name('tokens.destroy');
    });
});
