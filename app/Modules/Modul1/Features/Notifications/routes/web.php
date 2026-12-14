<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §4.6).

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::view('notifikasi', 'modul1-notifications::pages.index')->name('notifications.index');
});
