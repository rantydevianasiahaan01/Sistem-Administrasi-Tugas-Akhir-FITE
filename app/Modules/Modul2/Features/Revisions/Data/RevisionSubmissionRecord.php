<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

use DateTimeImmutable;

/**
 * Satu versi dokumen revisi beserta tanggapannya (baris revision_submissions, F09.2 v2.1).
 */
final readonly class RevisionSubmissionRecord
{
    /**
     * @param  list<RevisionResponse>  $responses  satu tanggapan per lembar masukan aktif
     */
    public function __construct(
        public int $version,
        public int $fileId,
        public ?string $note,
        public array $responses,
        public int $submittedBy,
        public DateTimeImmutable $submittedAt,
    ) {}
}
