<?php

declare(strict_types=1);

// Halaman kesiapan maju (Route API §9 "Halaman web M05"): /kelompok/{group}/kesiapan → m1.groups.readiness.

use App\Modules\Modul1\Features\Readiness\Http\Controllers\ReadinessPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->get('kelompok/{group}/kesiapan', ReadinessPageController::class)
    ->whereNumber('group')->name('groups.readiness');
