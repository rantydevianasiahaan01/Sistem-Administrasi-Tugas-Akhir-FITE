<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Registration;

final readonly class EligibleStudent
{
    public function __construct(
        public int $studentId,
        public int $registrationId,
        public int $periodId,
    ) {}
}
