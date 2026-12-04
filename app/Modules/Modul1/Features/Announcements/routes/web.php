<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §4.6).
// Hak lihat /pengumuman/{announcement} diperiksa komponen Livewire Show (403 di luar target, 404 draf).

use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::view('pengumuman', 'modul1-announcements::pages.index')->name('announcements.index');
    Route::view('pengumuman/{announcement}', 'modul1-announcements::pages.show')
        ->whereNumber('announcement')->name('announcements.show');
    Route::view('kelola/pengumuman', 'modul1-announcements::pages.manage')
        ->can('manage', Announcement::class)->name('announcements.manage');
});
