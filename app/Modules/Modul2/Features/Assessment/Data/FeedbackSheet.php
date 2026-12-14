<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Satu versi lembar masukan dosen untuk kelompok (baris feedback_sheets, F08.3 v2.1).
 */
final readonly class FeedbackSheet
{
    public function __construct(
        public int $lecturerId,
        public string $lecturerRole,
        public ?string $content,
        public ?int $feedbackFileId,
        public int $version,
        public FeedbackSheetStatus $status,
        public ?DateTimeImmutable $submittedAt,
    ) {}
}
