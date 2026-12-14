<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §7, halaman web M03).

use App\Modules\Modul1\Features\Workspace\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(WorkspaceController::class)->group(function () {
    Route::get('kelompok/{group}', 'page')->whereNumber('group')->name('groups.workspace');
    Route::get('kelompok-saya', 'mine')->name('kelompok.index'); // menu Mahasiswa "Kelompok Saya"
});
