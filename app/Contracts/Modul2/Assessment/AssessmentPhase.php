<?php

declare(strict_types=1);

namespace App\Contracts\Modul2\Assessment;

enum AssessmentPhase: string
{
    case NotStarted = 'not_started';
    case Submitted = 'submitted';
    case Scheduled = 'scheduled';
    case Held = 'held';
    case Revision = 'revision';
    case Completed = 'completed';
}
