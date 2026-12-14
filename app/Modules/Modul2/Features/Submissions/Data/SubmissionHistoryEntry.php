<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

use DateTimeImmutable;

/**
 * Satu entri riwayat pengajuan, pemeriksaan gate, penolakan, atau pengajuan ulang.
 */
final readonly class SubmissionHistoryEntry
{
    /**
     * @param  'success'|'warning'|'danger'|'info'|'neutral'  $tone
     */
    public function __construct(
        public int $cycle,
        public string $actorName,
        public string $stepLabel,
        public string $action,
        public string $tone,
        public DateTimeImmutable $occurredAt,
        public ?string $note = null,
    ) {}
}
