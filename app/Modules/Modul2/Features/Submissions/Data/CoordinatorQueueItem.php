<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

use DateTimeImmutable;

/**
 * Satu pengajuan yang menunggu approval akhir Koordinator TA (F06.4, PageKoorApproval).
 *
 * $tab adalah kunci tab kegiatan: sempro | ta1 | semhas | ta2.
 */
final readonly class CoordinatorQueueItem
{
    public function __construct(
        public SupervisorQueueItem $detail,
        public string $tab,
        public ?DateTimeImmutable $supervisorApprovedAt,
        public ?DateTimeImmutable $baafVerifiedAt = null,
    ) {}
}
