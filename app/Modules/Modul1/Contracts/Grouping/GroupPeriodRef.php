<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Grouping;

final readonly class GroupPeriodRef
{
    public function __construct(
        public int $groupId,
        public int $studyProgramId,
        public int $periodId,
    ) {}
}
