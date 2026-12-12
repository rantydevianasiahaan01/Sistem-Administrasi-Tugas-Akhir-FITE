<?php

declare(strict_types=1);

// Dimuat otomatis oleh Modul2ServiceProvider dengan stack middleware WEB dan prefiks nama 'm2.'.

use App\Modules\Modul2\Features\Scheduling\Http\Controllers\ScheduleIndexController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:mahasiswa|dosen|koordinator|baaf'])->group(function () {
    // Jadwal Seminar/Sidang (M07). URI & nama mengikuti Rancangan Route API v3 (prototipe Modul 1: /jadwal-sidang).
    // Mahasiswa memakai halaman asli; peran lain sementara diteruskan ke prototipe Modul 1 per peran.
    // Gembok "requires=kelompok" untuk mahasiswa dipasang otomatis oleh routes prototipe Modul 1.
    Route::get('jadwal-sidang', ScheduleIndexController::class)->name('schedules.index');
});
