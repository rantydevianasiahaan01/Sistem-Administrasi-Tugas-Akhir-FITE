<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Workspace;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;

/**
 * Peran pengguna di ruang kelompok tahap c (Route API §8: Anggota, PBU, PBP, KOOR).
 * Kontrak internal Modul 1, dipakai Guidance, WeeklyReports, dan Documents agar aturan aksesnya sama.
 *
 * - student      : anggota kelompok
 * - p1           : Pembimbing Utama (Pembimbing 1) — menyetujui MoM/LA, mereview dokumen
 * - p2           : Pembimbing Pendamping — melihat, mereview dokumen
 * - coordinator  : Koordinator prodi kelompok — membatalkan, memberi feedback, memvalidasi
 * - examiner     : penguji (hanya melihat dokumen)
 * - null         : tidak berhak
 */
final readonly class RoomActor
{
    private function __construct(
        public ?string $ctx,
        public int $userId,
        public GroupSummary $group,
    ) {}

    public static function of(GroupAccessGate $gate, GroupSummary $group, User $user): self
    {
        $ctx = match (true) {
            $gate->isMember($group->id, $user->id) => 'student',
            $gate->isPrimarySupervisor($group->id, $user->id) && $group->supervisorsPublished => 'p1',
            $gate->isSecondarySupervisor($group->id, $user->id) && $group->supervisorsPublished => 'p2',
            $gate->isCoordinatorOf($group->id, $user->id) => 'coordinator',
            $gate->isExaminer($group->id, $user->id) && $group->supervisorsPublished => 'examiner',
            default => null,
        };

        return new self($ctx, $user->id, $group);
    }

    public function isStudent(): bool
    {
        return $this->ctx === 'student';
    }

    public function isPrimary(): bool
    {
        return $this->ctx === 'p1';
    }

    public function isSupervisor(): bool
    {
        return in_array($this->ctx, ['p1', 'p2'], true);
    }

    public function isCoordinator(): bool
    {
        return $this->ctx === 'coordinator';
    }

    /** Anggota, pembimbing, atau koordinator: boleh membuka ruang bimbingan (bukan penguji). */
    public function canView(): bool
    {
        return in_array($this->ctx, ['student', 'p1', 'p2', 'coordinator'], true);
    }

    /** Ruang tahap c terbuka (pembimbing dipublikasikan, BR-27). */
    public function roomOpen(): bool
    {
        return $this->group->supervisorsPublished;
    }

    public function label(): string
    {
        return match ($this->ctx) {
            'p1' => 'Pembimbing Utama',
            'p2' => 'Pembimbing Pendamping',
            'coordinator' => 'Koordinator prodi',
            'examiner' => 'Penguji',
            default => '',
        };
    }
}
