<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Hasil penguncian nilai beserta hash SHA-256 dan entri audit decision_history (F08.8).
 */
final readonly class ScoreLockRecord
{
    /**
     * @param  array<string, mixed>  $historyEntry
     */
    public function __construct(
        public ScoreLockStatus $from,
        public ScoreLockStatus $to,
        public string $hashSha256,
        public DateTimeImmutable $lockedAt,
        public int $actorId,
        public ?string $actingAs,
        public ?int $grantId,
        public array $historyEntry,
    ) {}
}
