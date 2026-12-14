<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet;
use DateTimeImmutable;

/**
 * Daftar revisi wajib kelompok pasca sidang (baris revisions, F09.1 v2.1).
 * Tenggat (dueDate) kosong sampai ditetapkan Ketua Sidang pada F09.4.
 */
final readonly class RevisionRecord
{
    /**
     * @param  list<FeedbackSheet>  $feedbackSheets  versi terkirim terbaru per dosen sebagai sumber revisi
     */
    public function __construct(
        public int $assessmentResultId,
        public int $taGroupId,
        public RevisionStatus $status,
        public array $feedbackSheets,
        public ?DateTimeImmutable $dueDate = null,
        public ?int $dueSetBy = null,
        public ?DateTimeImmutable $dueSetAt = null,
        public ?DateTimeImmutable $openedAt = null,
    ) {}
}
