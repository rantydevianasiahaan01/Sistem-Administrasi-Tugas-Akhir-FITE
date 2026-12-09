<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

use DateTimeImmutable;

/**
 * Satu kelompok bimbingan yang artefak akhirnya menunggu persetujuan Pembimbing 1 (F11.2):
 * baris antrean "Menunggu persetujuan · Sidang TA-II" sekaligus isi tampilan "Pratinjau".
 */
final readonly class ArtifactReviewItem
{
    /**
     * @param  list<array{id: int, name: string, nim: string, classLabel: string, initials: string}>  $members
     * @param  list<string>  $memberNames
     * @param  list<ArtifactReviewFile>  $files
     */
    public function __construct(
        public int $groupId,
        public string $groupCode,
        public string $studyProgramCode,
        public string $title,
        public string $field,
        public array $members,
        public array $memberNames,
        public string $primarySupervisor,
        public ?string $secondarySupervisor,
        public DateTimeImmutable $submittedAt,
        public array $files,
    ) {}
}
