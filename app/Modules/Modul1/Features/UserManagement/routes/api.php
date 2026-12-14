<?php

declare(strict_types=1);

// Fitur UserManagement — Route API v3 §4.2. Prefix api/v1, nama api.v1.m1., dan middleware
// auth:sanctum + abilities:modul1:* + throttle:api dipasang Modul1ServiceProvider.

use App\Modules\Modul1\Features\UserManagement\Http\Controllers\CoordinatorHolderController;
use App\Modules\Modul1\Features\UserManagement\Http\Controllers\UserController;
use App\Modules\Modul1\Features\UserManagement\Http\Controllers\UserImportController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:baaf')->prefix('admin')->name('admin.')->group(function () {
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::put('users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
    Route::patch('users/{user}/status', [UserController::class, 'updateStatus'])->whereNumber('user')->name('users.status');
    Route::put('users/{user}/role', [UserController::class, 'updateRole'])->whereNumber('user')->name('users.role');
    Route::post('users/{user}/password-reset', [UserController::class, 'resetPassword'])
        ->whereNumber('user')->name('users.password-reset');

    Route::get('users/{user}/coordinator-holders', [CoordinatorHolderController::class, 'index'])
        ->whereNumber('user')->name('users.coordinator-holders.index');
    Route::post('users/{user}/coordinator-holders', [CoordinatorHolderController::class, 'store'])
        ->whereNumber('user')->name('users.coordinator-holders.store');

    Route::get('user-imports/template', [UserImportController::class, 'template'])->name('user-imports.template');
    Route::post('user-imports', [UserImportController::class, 'store'])->middleware('throttle:imports')->name('user-imports.store');
    Route::get('user-imports/{userImport}', [UserImportController::class, 'show'])->whereNumber('userImport')->name('user-imports.show');
    Route::get('user-imports/{userImport}/credentials', [UserImportController::class, 'credentials'])
        ->whereNumber('userImport')->name('user-imports.credentials');
});
