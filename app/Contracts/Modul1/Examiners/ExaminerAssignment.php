<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Examiners;

use DateTimeImmutable;

final readonly class ExaminerAssignment
{
    public function __construct(
        public int $groupId,
        public int $examiner1Id,
        public int $examiner2Id,
        public int $assignedBy,
        public DateTimeImmutable $assignedAt,
    ) {}
}
