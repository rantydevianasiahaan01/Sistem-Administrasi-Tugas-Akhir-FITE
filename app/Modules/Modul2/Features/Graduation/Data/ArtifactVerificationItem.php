<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Data;

use DateTimeImmutable;

/**
 * Satu kelompok yang artefak akhirnya sudah disetujui Pembimbing 1 dan menunggu verifikasi BAAF:
 * baris antrean "Menunggu verifikasi artefak · Sidang TA-II" sekaligus isi tampilan "Pratinjau" BAAF.
 */
final readonly class ArtifactVerificationItem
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
        public string $approvedByName,
        public DateTimeImmutable $approvedAt,
        public array $files,
    ) {}
}
