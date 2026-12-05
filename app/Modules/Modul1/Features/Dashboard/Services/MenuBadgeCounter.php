<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Dashboard\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Modules\Modul1\Contracts\Registration\RegistrationQueueReader;
use App\Modules\Modul1\Contracts\Titles\TitleProposalReader;
use App\Shared\Navigation\MenuBadgeSource;
use Throwable;

/**
 * Angka lencana menu per peran (HTML v6 sidebar). Hanya angka yang datanya sudah ada di Modul 1;
 * fitur yang belum dibangun tidak diberi lencana (bukan angka palsu).
 *
 * - koordinator.pendaftaran : pendaftaran Menunggu Verifikasi periode aktif
 * - koordinator.pembimbing  : usulan dipilih dosen (perlu validasi) + kelompok siap publikasi pembimbing
 * - dosen.usulan            : usulan judul prodi yang menunggu dosen
 * - mahasiswa.pendaftaran   : 1 bila pendaftaran berstatus Perlu Perbaikan
 */
final class MenuBadgeCounter implements MenuBadgeSource
{
    public function __construct(
        private readonly PeriodReader $periods,
        private readonly RegistrationQueueReader $registrations,
        private readonly GroupReader $groups,
        private readonly GroupAccessGate $gate,
        private readonly TitleProposalReader $titles,
    ) {}

    public function counts(User $user, string $role): array
    {
        try {
            return match ($role) {
                'koordinator' => $this->coordinator($user),
                'dosen' => $user->study_program_id === null ? [] : [
                    'usulan' => $this->titles->countByStatus($this->groups->groupIdsInProgram($user->study_program_id), 'pending_lecturer'),
                ],
                'mahasiswa' => $this->student($user),
                default => [],
            };
        } catch (Throwable) {
            return []; // lencana tidak boleh menggagalkan halaman
        }
    }

    /** @return array<string, int> */
    private function coordinator(User $user): array
    {
        $period = $user->study_program_id === null ? null : $this->periods->activePeriod($user->study_program_id);
        if ($period === null) {
            return [];
        }
        $ids = $this->groups->groupIdsInProgram($user->study_program_id, $period->id);
        $ready = 0;
        foreach ($ids as $id) {
            $g = $this->gate->summary($id);
            $ready += ($g->currentTitle !== null && ! $g->supervisorsPublished) ? 1 : 0;
        }

        return [
            'pendaftaran' => $this->registrations->pendingCount($period->id),
            'pembimbing' => $this->titles->countByStatus($ids, 'selected') + $ready,
        ];
    }

    /** @return array<string, int> */
    private function student(User $user): array
    {
        $period = $user->study_program_id === null ? null : $this->periods->activePeriod($user->study_program_id);

        return $period === null ? [] : ['pendaftaran' => $this->registrations->statusOf($user->id, $period->id) === 'needs_fix' ? 1 : 0];
    }
}
