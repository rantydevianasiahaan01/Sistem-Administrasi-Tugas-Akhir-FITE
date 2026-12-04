<?php

declare(strict_types=1);

// Fitur Announcements (L1): announcements, announcement_attachments, announcement_study_program.
// FR-M00-08 (lampiran PDF), FR-M00-13 (kelola + tampil pengumuman).
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Modules\Modul1\Contracts\Announcements\AnnouncementFeed;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Policies\AnnouncementPolicy;
use App\Modules\Modul1\Features\Announcements\Services\AttachmentFileAccess;
use App\Modules\Modul1\Features\Announcements\Services\DatabaseAnnouncementFeed;
use App\Modules\Modul1\Features\Announcements\Services\DatabaseAnnouncementService;

return [
    'bind' => [
        AnnouncementService::class => DatabaseAnnouncementService::class, // kontrak publik → Grouping (SK), Modul 2
        AnnouncementFeed::class => DatabaseAnnouncementFeed::class,       // internal → Dashboard (Beranda)
    ],
    'policies' => [
        Announcement::class => AnnouncementPolicy::class,
    ],
    'file_access' => [
        AttachmentFileAccess::class, // lampiran pengumuman
    ],
];
