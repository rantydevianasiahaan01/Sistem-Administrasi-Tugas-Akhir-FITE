<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §7.1 (FR-M03-02, FR-M03-10). Hak akses lewat GroupPolicy.
// Binding {group} dipasang lewat 'route_bindings' di bindings.php (Spesifikasi Kontrak §2.5).

use App\Modules\Modul1\Features\Grouping\Http\Controllers\GroupController;
use App\Modules\Modul1\Features\Grouping\Http\Controllers\LecturerGroupsController;
use App\Modules\Modul1\Features\Grouping\Http\Controllers\SupervisorController;
use App\Modules\Modul1\Features\Grouping\Http\Controllers\SupervisorSkController;
use Illuminate\Support\Facades\Route;

// Penetapan dan publikasi pembimbing (FR-M03-04; Route API §7.3).
Route::controller(SupervisorController::class)->group(function () {
    Route::put('groups/{group}/supervisors', 'assign')->whereNumber('group')->name('groups.supervisors.assign');
    Route::post('groups/{group}/supervisors/publish', 'publish')->whereNumber('group')->name('groups.supervisors.publish');
    Route::get('supervisor-mappings', 'mappings')->name('supervisor-mappings.index');
    Route::post('supervisor-mappings/publish', 'publishMany')->name('supervisor-mappings.publish');
});

// Ekspor data SK Pembimbing (FR-M03-07; Route API §7.3). Penerbitan SK lewat pengumuman berlampiran.
Route::get('exports/supervisor-sk', [SupervisorSkController::class, 'download'])->name('exports.supervisor-sk');

// Anak bimbingan (FR-M03-12) dan Anak penguji (FR-M03-13, baca saja; Route API §7.3).
Route::get('lecturer/supervised-groups', [LecturerGroupsController::class, 'supervised'])->name('lecturer.supervised-groups');
Route::get('lecturer/examined-groups', [LecturerGroupsController::class, 'examined'])->name('lecturer.examined-groups');

Route::controller(GroupController::class)->prefix('groups')->name('groups.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('next-name', 'nextName')->name('next-name');
    Route::get('available-students', 'availableStudents')->name('available-students');
    Route::post('/', 'store')->name('store');
    Route::get('{group}', 'show')->whereNumber('group')->name('show');
    Route::put('{group}', 'update')->whereNumber('group')->name('update');
    Route::delete('{group}', 'destroy')->whereNumber('group')->name('destroy');
});
