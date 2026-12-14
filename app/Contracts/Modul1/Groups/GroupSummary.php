<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Groups;

final readonly class GroupSummary
{
    /**
     * @param  list<GroupMember>  $members  anggota aktif
     * @param  list<GroupLecturer>  $lecturers  pembimbing dan penguji aktif
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $officialCode,
        public int $studyProgramId,
        public int $periodId,
        public ?string $currentTitle,
        public string $roomStage,
        public bool $supervisorsPublished,
        public array $members,
        public array $lecturers,
    ) {}
}
