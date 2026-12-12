<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Hasil penguncian nilai saat dikirim penilai beserta entri decision_history (F08.9).
 */
final readonly class ScoreLockRecord
{
    /**
     * @param  array<string, mixed>  $historyEntry
     */
    public function __construct(
        public ScoreLockStatus $from,
        public ScoreLockStatus $to,
        public DateTimeImmutable $lockedAt,
        public int $actorId,
        public array $historyEntry,
    ) {}
}
