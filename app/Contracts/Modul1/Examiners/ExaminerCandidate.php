<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Examiners;

final readonly class ExaminerCandidate
{
    public function __construct(
        public int $lecturerId,
        public string $name,
        public string $username,
        public int $activeExaminingCount,
    ) {}
}
