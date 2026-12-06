<?php

declare(strict_types=1);

// Halaman web M04 (Route API §8 "Halaman web M04"). Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1.
// Hak akses: anggota, pembimbing (setelah publikasi), dan Koordinator prodi kelompok (RoomActor).

use App\Modules\Modul1\Features\Guidance\Http\Controllers\GuidancePageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(GuidancePageController::class)->group(function () {
    Route::get('kelompok/{group}/jadwal', 'sessions')->whereNumber('group')->name('groups.sessions');
    Route::get('kelompok/{group}/mom', 'sessions')->whereNumber('group')->name('groups.moms');
    Route::get('kelompok/{group}/formulir-bimbingan', 'forms')->whereNumber('group')->name('groups.guidance-forms');
});
