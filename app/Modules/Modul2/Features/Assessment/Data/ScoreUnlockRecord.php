<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Hasil pembukaan kunci nilai oleh Koordinator TA beserta alasan (tabel score_unlocks)
 * dan entri decision_history (F08.9).
 */
final readonly class ScoreUnlockRecord
{
    /**
     * @param  array<string, mixed>  $historyEntry
     */
    public function __construct(
        public ScoreLockStatus $from,
        public ScoreLockStatus $to,
        public string $reason,
        public DateTimeImmutable $unlockedAt,
        public int $actorId,
        public array $historyEntry,
    ) {}
}
