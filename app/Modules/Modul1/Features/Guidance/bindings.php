<?php

declare(strict_types=1);

use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Features\Guidance\Services\DatabaseGuidanceProgressReader;
use App\Modules\Modul1\Features\Guidance\Services\GuidanceFileAccess;

// Fitur Guidance (L4): guidance_schedules, minutes_of_meetings, mom_attendances, action_items, guidance_forms.
return [
    'bind' => [
        GuidanceProgressReader::class => DatabaseGuidanceProgressReader::class, // internal → Readiness, Monitoring
    ],
    'file_access' => [GuidanceFileAccess::class],
];
