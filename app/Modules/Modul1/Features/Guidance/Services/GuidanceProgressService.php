<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Shared\Support\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * Bimbingan valid per mahasiswa (FR-M04-05): MoM berstatus `approved` (disetujui Pembimbing Utama lalu divalidasi
 * Koordinator TA, tidak dibatalkan) dan mahasiswa tercatat hadir. Ditampilkan "6 dari 8 bimbingan".
 */
final class GuidanceProgressService
{
    public function __construct(
        private readonly GuidanceCalendar $calendar,
        private readonly RequestMemo $memo,
        private readonly PeriodReader $periods,
    ) {}

    public function validCount(int $groupId, int $studentId): int
    {
        return $this->validCounts($groupId)[$studentId] ?? 0;
    }

    /** Bimbingan valid semua mahasiswa kelompok dalam satu query (dimemo per request). @return array<int, int> */
    public function validCounts(int $groupId): array
    {
        return $this->memo->perGroup('guidance.valid', $groupId, function (array $ids) {
            $out = [];
            foreach (DB::table('minutes_of_meetings as m')->join('mom_attendances as a', 'a.mom_id', '=', 'm.id')
                ->whereIn('m.ta_group_id', $ids)->where('m.status', 'approved')
                ->where('a.participant_type', 'member')->where('a.attendance_status', 'present')
                ->groupBy('m.ta_group_id', 'a.user_id')->selectRaw('m.ta_group_id, a.user_id, count(*) as n')->get() as $r) {
                $out[(int) $r->ta_group_id][(int) $r->user_id] = (int) $r->n;
            }

            return $out;
        }, []);
    }

    /**
     * Fase TA-I (syarat maju) dan semester berjalan (prototipe v6). Kelompok terikat satu periode semester,
     * sehingga sesi sah semester = sesi sah kelompok pada periode itu.
     *
     * @return list<array{student_id:int, name:string, username:string, valid_count:int, minimum:int, semester_minimum:int, semester_label:string}>
     */
    public function forGroup(GroupSummary $group): array
    {
        $min = $this->calendar->minimum($group->id);
        $semMin = $this->calendar->semesterMinimum($group->id);
        $p = $this->periods->find($group->periodId);
        $label = $p === null ? 'Semester berjalan' : 'Semester '.($p->semester === 'even' ? 'Genap' : 'Ganjil').' '.$p->name;

        return array_map(fn ($m) => [
            'student_id' => $m->studentId, 'name' => $m->name, 'username' => $m->username,
            'valid_count' => $this->validCount($group->id, $m->studentId), 'minimum' => $min,
            'semester_minimum' => $semMin, 'semester_label' => $label,
        ], $group->members);
    }
}
