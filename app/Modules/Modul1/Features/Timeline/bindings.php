<?php

declare(strict_types=1);

use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Modules\Modul1\Contracts\Timeline\StageSchedule;
use App\Modules\Modul1\Features\Timeline\Services\StageScheduleService;
use App\Modules\Modul1\Features\Timeline\Services\WindowService;

// Fitur Timeline (L1): timeline_activities. Membaca tahap lewat StageDirectory (Configuration)
// dan periode kelompok lewat GroupConfigSource (Grouping) — keduanya kontrak internal (DIP).
return [
    'bind' => [
        TimelineWindowService::class => WindowService::class, // kontrak publik → Modul 2
        StageSchedule::class => StageScheduleService::class,  // internal → Configuration (kartu Tahapan TA)
    ],
    'file_access' => [],
];
