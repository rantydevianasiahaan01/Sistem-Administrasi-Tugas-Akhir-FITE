<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Contracts\Modul1\Groups\GroupSummary;
use Illuminate\Support\Facades\DB;

/**
 * Bimbingan valid per mahasiswa (FR-M04-05): MoM berstatus `approved` (disetujui Pembimbing Utama, tidak dibatalkan
 * Koordinator) dan mahasiswa tercatat hadir. Ditampilkan "6 dari 8 bimbingan".
 */
final class GuidanceProgressService
{
    public function __construct(private readonly GuidanceCalendar $calendar) {}

    public function validCount(int $groupId, int $studentId): int
    {
        return DB::table('minutes_of_meetings as m')
            ->join('mom_attendances as a', 'a.mom_id', '=', 'm.id')
            ->where('m.ta_group_id', $groupId)->where('m.status', 'approved')
            ->where('a.user_id', $studentId)->where('a.participant_type', 'member')->where('a.attendance_status', 'present')
            ->count();
    }

    /** @return list<array{student_id:int, name:string, username:string, valid_count:int, minimum:int}> */
    public function forGroup(GroupSummary $group): array
    {
        $min = $this->calendar->minimum($group->id);

        return array_map(fn ($m) => [
            'student_id' => $m->studentId, 'name' => $m->name, 'username' => $m->username,
            'valid_count' => $this->validCount($group->id, $m->studentId), 'minimum' => $min,
        ], $group->members);
    }
}
