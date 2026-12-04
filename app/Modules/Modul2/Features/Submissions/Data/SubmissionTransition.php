<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

/**
 * Hasil satu perpindahan status, untuk dicatat sebagai riwayat langkah approval (BR-15).
 */
final readonly class SubmissionTransition
{
    public function __construct(
        public SubmissionStatus $from,
        public SubmissionStatus $to,
        public ?ApprovalStep $step,
        public ?string $note = null,
    ) {}
}
