<?php

declare(strict_types=1);

use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use App\Modules\Modul1\Features\WeeklyReports\Console\SendLaReminders;
use App\Modules\Modul1\Features\WeeklyReports\Services\DatabaseWeeklyReportReader;
use App\Modules\Modul1\Features\WeeklyReports\Services\WeeklyReportFileAccess;

// Fitur WeeklyReports (L4): weekly_activity_reports, la_feedbacks.
return [
    'bind' => [
        WeeklyReportReader::class => DatabaseWeeklyReportReader::class, // internal → Monitoring
    ],
    'file_access' => [WeeklyReportFileAccess::class],
    'commands' => [SendLaReminders::class],
];
