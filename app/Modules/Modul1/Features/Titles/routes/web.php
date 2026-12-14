<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack WEB dan prefiks nama m1. (Route API §7, halaman web M03).

use App\Modules\Modul1\Features\Titles\Http\Controllers\GroupTitlePageController;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('kelompok/{group}/judul', GroupTitlePageController::class)->whereNumber('group')->name('groups.title');
    Route::view('usulan-judul', 'modul1-titles::pages.lecturer-proposals')
        ->can('viewAny', TitleProposal::class)->name('title-proposals.index');
    Route::view('penetapan-pembimbing', 'modul1-titles::pages.supervisor-validations')
        ->can('viewValidations', TitleProposal::class)->name('supervisors.validation');
});

// Topik dosen (FR-M03-01): Dosen "Topik TA", Koordinator "Verifikasi Topik Dosen".
Route::middleware(['auth', 'role:dosen'])->group(fn () => Route::view('topik-saya', 'modul1-titles::pages.lecturer-topics')->name('topik.index'));
Route::middleware(['auth', 'role:koordinator'])->group(fn () => Route::view('topik-dosen', 'modul1-titles::pages.coordinator-topics')->name('topik-dosen.index'));
