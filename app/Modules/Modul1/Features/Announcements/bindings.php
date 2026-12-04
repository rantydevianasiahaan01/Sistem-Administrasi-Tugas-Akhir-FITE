<?php

declare(strict_types=1);

// Fitur Announcements (FR-M00-08, FR-M00-13): announcements, announcement_attachments,
// announcement_study_program.
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Modules\Modul1\Contracts\Announcements\AnnouncementFeed;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Policies\AnnouncementPolicy;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementFileAccess;
use App\Modules\Modul1\Features\Announcements\Services\DatabaseAnnouncementFeed;
use App\Modules\Modul1\Features\Announcements\Services\DatabaseAnnouncementService;

return [
    'bind' => [
        AnnouncementService::class => DatabaseAnnouncementService::class, // kontrak publik → Modul 2
        AnnouncementFeed::class => DatabaseAnnouncementFeed::class,       // internal → Dashboard
    ],
    'policies' => [
        Announcement::class => AnnouncementPolicy::class,
    ],
    'file_access' => [AnnouncementFileAccess::class],
];
