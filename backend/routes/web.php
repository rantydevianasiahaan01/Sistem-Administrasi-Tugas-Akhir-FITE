<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

// Modul 1 (Kelompok 4 / Tim A)
Route::middleware(['auth', 'verified'])
    ->prefix('modul1')
    ->name('modul1.')
    ->group(__DIR__.'/modul1.php');

// Modul 2 (Kelompok 5 / Tim B)
Route::middleware(['auth', 'verified'])
    ->prefix('asesmen')
    ->name('modul2.')
    ->group(__DIR__.'/modul2.php');
