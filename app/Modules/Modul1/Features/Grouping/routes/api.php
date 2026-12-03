<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §7.1 (FR-M03-02, FR-M03-10). Hak akses lewat GroupPolicy.
// Binding {group} dipasang lewat 'route_bindings' di bindings.php (Spesifikasi Kontrak §2.5).

use App\Modules\Modul1\Features\Grouping\Http\Controllers\GroupController;
use Illuminate\Support\Facades\Route;

Route::controller(GroupController::class)->prefix('groups')->name('groups.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('next-name', 'nextName')->name('next-name');
    Route::get('available-students', 'availableStudents')->name('available-students');
    Route::post('/', 'store')->name('store');
    Route::get('{group}', 'show')->whereNumber('group')->name('show');
    Route::put('{group}', 'update')->whereNumber('group')->name('update');
    Route::delete('{group}', 'destroy')->whereNumber('group')->name('destroy');
});
