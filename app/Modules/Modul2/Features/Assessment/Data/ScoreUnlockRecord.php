<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Hasil pembukaan kunci nilai oleh Koordinator beserta alasan dan entri audit (F08.8).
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
        public ?string $actingAs,
        public ?int $grantId,
        public array $historyEntry,
    ) {}
}
