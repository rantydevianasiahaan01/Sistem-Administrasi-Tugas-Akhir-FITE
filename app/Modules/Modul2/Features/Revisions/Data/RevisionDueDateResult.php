<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

use DateTimeImmutable;

/**
 * Hasil penetapan atau perubahan tenggat revisi oleh Ketua Sidang (F09.4 v2.1).
 */
final readonly class RevisionDueDateResult
{
    /**
     * @param  array<string, mixed>  $historyEntry  entri untuk revisions.decision_history
     */
    public function __construct(
        public ?DateTimeImmutable $previousDueDate,
        public DateTimeImmutable $dueDate,
        public int $dueSetBy,
        public DateTimeImmutable $dueSetAt,
        public bool $notifyStudents,
        public array $historyEntry,
    ) {}

    public function isUpdate(): bool
    {
        return $this->previousDueDate !== null;
    }
}
