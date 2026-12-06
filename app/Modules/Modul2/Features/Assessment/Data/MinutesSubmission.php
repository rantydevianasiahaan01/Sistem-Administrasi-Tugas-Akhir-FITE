<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Satu versi unggahan berita acara oleh Ketua Sidang (baris minutes_submissions, F08.6 v2.1).
 */
final readonly class MinutesSubmission
{
    public function __construct(
        public int $version,
        public string $minutesNumber,
        public AssessmentOutcome $outcome,
        public int $fileId,
        public int $submittedBy,
        public DateTimeImmutable $submittedAt,
    ) {}
}
