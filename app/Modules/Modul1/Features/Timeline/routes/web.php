<?php

declare(strict_types=1);

// Halaman web Timeline Periode (FR-M01-03). Menggantikan prototipe dengan nama route yang sama (m1.timeline.index).

use App\Modules\Modul1\Features\Timeline\Services\TimelineService;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::view('timeline', 'modul1-timeline::pages.timeline')->name('timeline.index');
    Route::get('timeline/template', function (TimelineService $svc) {
        abort_unless(request()->user()->isCoordinator(), 403);

        return response()->download($svc->templatePath(), 'template-impor-timeline.xlsx')->deleteFileAfterSend();
    })->middleware('role:koordinator')->name('timeline.template');
});
