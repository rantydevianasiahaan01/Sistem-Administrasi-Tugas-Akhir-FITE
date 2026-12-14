<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §4.6).
// Halaman memuat komponen Livewire; hak akses dicek lagi di tiap aksi komponen.

use App\Modules\Modul1\Features\MasterData\Models\AcademicPeriod;
use App\Modules\Modul1\Features\MasterData\Models\Room;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('master')->name('master.')->group(function () {
    Route::view('periode', 'modul1-master-data::pages.periods')
        ->can('viewAny', AcademicPeriod::class)->name('periods');
    Route::view('ruangan', 'modul1-master-data::pages.rooms')
        ->can('create', Room::class)->name('rooms');
});
