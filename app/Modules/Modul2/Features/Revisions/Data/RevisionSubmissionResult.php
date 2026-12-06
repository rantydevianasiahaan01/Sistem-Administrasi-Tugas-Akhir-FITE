<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

/**
 * Hasil pengiriman dokumen revisi: versi baru, perubahan status revisi, dan entri riwayat (F09.2).
 */
final readonly class RevisionSubmissionResult
{
    /**
     * @param  array<string, mixed>  $historyEntry
     */
    public function __construct(
        public RevisionSubmissionRecord $submission,
        public RevisionStatus $from,
        public RevisionStatus $to,
        public array $historyEntry,
    ) {}
}
