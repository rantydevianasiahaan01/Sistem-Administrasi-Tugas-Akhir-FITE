<?php

declare(strict_types=1);

// Fitur Notifications (L0): tabel notifications. FR-M00-07.
// Fitur lain dan Modul 2 hanya mengirim lewat kontrak NotificationService.
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Modules\Modul1\Features\Notifications\Models\Notification;
use App\Modules\Modul1\Features\Notifications\Policies\NotificationPolicy;
use App\Modules\Modul1\Features\Notifications\Services\DatabaseNotificationService;

return [
    'bind' => [
        NotificationService::class => DatabaseNotificationService::class, // kontrak publik → semua fitur + Modul 2
    ],
    'policies' => [
        Notification::class => NotificationPolicy::class,
    ],
    'file_access' => [],
];
