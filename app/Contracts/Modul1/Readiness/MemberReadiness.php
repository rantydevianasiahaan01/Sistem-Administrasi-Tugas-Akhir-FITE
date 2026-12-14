<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Readiness;

final readonly class MemberReadiness
{
    /** @param list<ReadinessCheck> $checks */
    public function __construct(
        public int $studentId,
        public string $name,
        public bool $ready,
        public array $checks,
    ) {}
}
