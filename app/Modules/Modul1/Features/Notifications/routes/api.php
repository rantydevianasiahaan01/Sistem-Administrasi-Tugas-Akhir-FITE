<?php

declare(strict_types=1);

// Dimuat Modul1ServiceProvider dengan stack API, prefix api/v1, nama api.v1.m1.
// Route API v3 §4.4 (FR-M00-07). Hanya notifikasi milik sendiri (NotificationPolicy).

use App\Modules\Modul1\Features\Notifications\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('unread-count', 'unreadCount')->name('unread-count');
    Route::post('read-all', 'readAll')->name('read-all');
    Route::post('{notification}/read', 'read')->whereUuid('notification')->name('read');
});
