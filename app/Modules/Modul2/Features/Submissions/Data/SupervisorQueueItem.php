<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

use DateTimeImmutable;

/**
 * Satu item pengajuan kelompok yang menunggu persetujuan Pembimbing 1 (F06.3, F06.6).
 */
final readonly class SupervisorQueueItem
{
    /**
     * @param  list<array{id: int, name: string, nim: string, classLabel: string, initials: string}>  $members
     * @param  list<string>  $memberNames
     * @param  list<SupervisorReviewFileRow>  $files
     */
    public function __construct(
        public int $submissionId,
        public int $cycle,
        public int $groupId,
        public string $groupCode,
        public string $studyProgramCode,
        public string $title,
        public string $field,
        public array $members,
        public array $memberNames,
        public string $primarySupervisor,
        public ?string $secondarySupervisor,
        public int $stageId,
        public string $stageName,
        public DateTimeImmutable $submittedAt,
        public array $files,
        public ?string $studentNote = null,
    ) {}
}
