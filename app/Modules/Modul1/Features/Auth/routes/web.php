<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §4.6).
// Halaman /login dan POST /login, /logout disediakan Fortify (view modul1-auth::login,
// autentikasi lewat AccountAuthenticator; lihat App\Providers\FortifyServiceProvider).

use App\Modules\Modul1\Features\Auth\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('profil/kata-sandi', [ProfileController::class, 'editPassword'])->name('profile.password');
    Route::put('profil/kata-sandi', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:login')
        ->name('profile.password.update');
});
