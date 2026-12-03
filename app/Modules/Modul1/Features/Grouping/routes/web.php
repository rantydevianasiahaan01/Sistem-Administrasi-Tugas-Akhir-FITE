<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §7, halaman web M03).
// /kelompok/{group} (ruang kelompok) milik fitur Workspace.

use App\Modules\Modul1\Features\Grouping\Models\Group;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('kelompok')->name('groups.')->group(function () {
    Route::view('/', 'modul1-grouping::pages.index')->can('viewAny', Group::class)->name('index');
    Route::view('buat', 'modul1-grouping::pages.create')->can('create', Group::class)->name('create');
});
