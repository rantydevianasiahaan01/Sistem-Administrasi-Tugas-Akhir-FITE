<?php

declare(strict_types=1);

namespace Tests\Features\Modul2\Support;

use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupLecturer;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use Closure;

/** TAIF-1 pada data fake belum punya penguji; gate pengajuan mewajibkannya, jadi tes menetapkannya di sini. */
final class PengujiDitetapkan implements GroupAccessGate
{
    private function __construct(private readonly GroupAccessGate $inner) {}

    public static function pasang(): void
    {
        app()->instance(GroupAccessGate::class, new self(app(GroupAccessGate::class)));
    }

    /** Penguji hanya terpasang selama $aksi, lalu roster asli dipulihkan. */
    public static function selama(Closure $aksi): mixed
    {
        $asli = app(GroupAccessGate::class);
        self::pasang();

        try {
            return $aksi();
        } finally {
            app()->instance(GroupAccessGate::class, $asli);
        }
    }

    public function rolesIn(int $groupId, int $userId): array
    {
        return $this->inner->rolesIn($groupId, $userId);
    }

    public function isMember(int $groupId, int $userId): bool
    {
        return $this->inner->isMember($groupId, $userId);
    }

    public function isPrimarySupervisor(int $groupId, int $userId): bool
    {
        return $this->inner->isPrimarySupervisor($groupId, $userId);
    }

    public function isSecondarySupervisor(int $groupId, int $userId): bool
    {
        return $this->inner->isSecondarySupervisor($groupId, $userId);
    }

    public function isExaminer(int $groupId, int $userId): bool
    {
        return $this->inner->isExaminer($groupId, $userId);
    }

    public function isCoordinatorOf(int $groupId, int $userId): bool
    {
        return $this->inner->isCoordinatorOf($groupId, $userId);
    }

    public function summary(int $groupId): GroupSummary
    {
        return $this->denganPenguji($this->inner->summary($groupId));
    }

    public function summariesFor(int $userId, ?int $periodId = null): array
    {
        return array_map($this->denganPenguji(...), $this->inner->summariesFor($userId, $periodId));
    }

    private function denganPenguji(GroupSummary $g): GroupSummary
    {
        if ($g->id !== 1) {
            return $g;
        }

        return new GroupSummary(
            $g->id, $g->name, $g->officialCode, $g->studyProgramId, $g->periodId, $g->currentTitle, $g->roomStage, $g->supervisorsPublished, $g->members,
            [
                ...$g->lecturers,
                new GroupLecturer(S::D3, S::userName(S::D3), GroupRole::Examiner1),
                new GroupLecturer(S::D4, S::userName(S::D4), GroupRole::Examiner2),
            ],
        );
    }
}
