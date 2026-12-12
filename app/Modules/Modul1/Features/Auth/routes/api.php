<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API (auth:sanctum, akun aktif,
// abilities:modul1:*, paksa ganti kata sandi, throttle:api), prefix api/v1, nama api.v1.m1.

use App\Modules\Modul1\Features\Auth\Http\Controllers\MeController;
use Illuminate\Support\Facades\Route;

Route::get('me', [MeController::class, 'show'])->name('me');
Route::put('me/password', [MeController::class, 'updatePassword'])->middleware('throttle:login')->name('me.password');
