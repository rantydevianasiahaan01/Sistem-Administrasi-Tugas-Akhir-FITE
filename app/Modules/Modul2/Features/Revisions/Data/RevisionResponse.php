<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

/**
 * Tanggapan mahasiswa atas satu versi lembar masukan dosen (baris revision_responses, F09.2 v2.1).
 * Pasangan (lecturerId, feedbackVersion) menunjuk satu baris feedback_sheets.
 */
final readonly class RevisionResponse
{
    public function __construct(
        public int $lecturerId,
        public int $feedbackVersion,
        public string $response,
    ) {}
}
