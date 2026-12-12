<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §4.1 (GET /me/group) dan §7.1 (GET /groups/{group}/workspace), FR-M03-11.

use App\Modules\Modul1\Features\Workspace\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::controller(WorkspaceController::class)->group(function () {
    Route::get('groups/{group}/workspace', 'show')->whereNumber('group')->name('groups.workspace');
    Route::get('me/group', 'myGroup')->name('me.group');
});
