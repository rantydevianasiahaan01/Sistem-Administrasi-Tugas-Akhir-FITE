<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Readiness;

use App\Contracts\Modul1\Common\ResourceNotFoundException;

interface ReadinessService
{
    /** @throws ResourceNotFoundException */
    public function evaluate(int $groupId, int $stageId): GroupReadiness;
}
