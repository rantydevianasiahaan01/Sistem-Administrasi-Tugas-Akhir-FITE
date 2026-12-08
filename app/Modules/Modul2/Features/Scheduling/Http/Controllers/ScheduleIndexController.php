<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupRole;
use App\Models\User;
use App\Modules\Modul2\Features\Scheduling\Data\ScheduleCard;
use App\Modules\Modul2\Features\Scheduling\Services\StudentScheduleService;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use App\Shared\Navigation\CurrentRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Halaman /jadwal-sidang (route m2.schedules.index).
 *
 * - Mahasiswa: "Jadwal Seminar/Sidang" asli (M07, HTML v6 #/m2/mhs-jadwal) — kartu jadwal terbit kelompoknya.
 * - Dosen, Koordinator TA, BAAF: tetap memakai tampilan prototipe Modul 1 per peran sampai halaman aslinya dibuat.
 *
 * Simulasi (hanya local/testing): ?simulasi=sempro|ta1|semhas|ta2 (1–4 jadwal terbit, tahap sebelumnya "Selesai")
 * atau ?simulasi=kosong (empty state).
 */
final class ScheduleIndexController
{
    /** Peta peran → tampilan prototipe Modul 1 (sama dengan pendaftaran prototipe m2.schedules.index sebelumnya). */
    private const PROTOTYPE_VIEWS = [
        'dosen' => 'm2-dsn-jadwal',
        'koordinator' => 'm2-koor-penjadwalan',
        'baaf' => 'm2-baaf-ruang-zoom',
    ];

    public function __invoke(Request $request, StudentScheduleService $schedules, SubmissionService $submissions): View
    {
        /** @var User $user */
        $user = $request->user();

        if (CurrentRole::for($user) !== 'mahasiswa') {
            return view('modul1-prototypes::pages.m2-per-peran', ['peta' => self::PROTOTYPE_VIEWS]);
        }

        $simulasi = app()->environment(['local', 'testing'])
            ? strtolower(trim((string) $request->query('simulasi', '')))
            : '';

        if ($simulasi !== '') {
            $sample = $schedules->sampleCards($simulasi);
            if ($sample !== null) {
                return $this->page($sample, simulated: true);
            }
        }

        $group = $submissions->resolveStudentGroup($user);
        if ($group === null) {
            return $this->page([], simulated: false);
        }

        $supervisors = array_values(array_filter([
            $submissions->lecturerNameByRole($group, GroupRole::PrimarySupervisor),
            $submissions->lecturerNameByRole($group, GroupRole::SecondarySupervisor),
        ]));

        return $this->page($schedules->publishedForGroup(
            $group->id,
            $submissions->lecturerNameByRole($group, GroupRole::Examiner1),
            $submissions->lecturerNameByRole($group, GroupRole::Examiner2),
            $supervisors,
        ), simulated: false);
    }

    /** @param  list<ScheduleCard>  $cards */
    private function page(array $cards, bool $simulated): View
    {
        return view('modul2-scheduling::pages.student-schedule', [
            'cards' => $cards,
            'simulated' => $simulated,
        ]);
    }
}
