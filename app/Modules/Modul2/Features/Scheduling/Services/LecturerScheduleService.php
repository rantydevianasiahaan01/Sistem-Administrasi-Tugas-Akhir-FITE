<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Services;

use App\Modules\Modul2\Features\Scheduling\Data\LecturerScheduleRow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Data halaman "Jadwal" Dosen (M07, HTML v6 #/m2/dsn-jadwal): jadwal terbit (assessment_schedules.status = published)
 * pada keempat kegiatan asesmen untuk kelompok tempat dosen aktif sebagai pembimbing atau penguji.
 * Dosen lain tidak pernah melihat jadwal kelompok yang tidak ia bimbing/uji.
 */
final class LecturerScheduleService
{
    /** Perkiraan jumlah berkas sidang pada kartu Jadwal; daftar sebenarnya di Ruang Ujian dibaca dari Modul 1 (ExamDefenseFilesService::filesFor). */
    public const DEFENSE_FILE_COUNT = 7;

    /** @var array<string, string> */
    public const ROLE_LABELS = [
        'supervisor_1' => 'Pembimbing 1 · Ketua Sidang',
        'supervisor_2' => 'Pembimbing 2',
        'examiner_1' => 'Penguji 1 · Ketua Penguji',
        'examiner_2' => 'Penguji 2 · Anggota Penguji',
    ];

    private const ROLE_ORDER = ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'];

    /**
     * Jadwal terbit milik dosen, urut tanggal lalu jam pelaksanaan.
     * Jadwal yang tanggalnya sudah lewat atau pengajuannya berstatus completed ditandai "Selesai".
     *
     * @return list<LecturerScheduleRow>
     */
    public function publishedForLecturer(int $lecturerId, ?CarbonImmutable $today = null): array
    {
        try {
            $rows = DB::table('assessment_schedules as sch')
                ->join('assessment_submissions as sub', 'sub.id', '=', 'sch.assessment_submission_id')
                ->join('ta_groups as g', 'g.id', '=', 'sub.ta_group_id')
                ->join('group_lecturers as gl', function ($join) use ($lecturerId): void {
                    $join->on('gl.ta_group_id', '=', 'sub.ta_group_id')
                        ->where('gl.lecturer_id', '=', $lecturerId)
                        ->where('gl.is_active', '=', true);
                })
                ->leftJoin('stages as st', 'st.id', '=', 'sub.stage_id')
                ->leftJoin('rooms as r', 'r.id', '=', 'sch.room_id')
                ->where('sch.status', 'published')
                ->orderBy('sch.exam_date')
                ->orderBy('sch.start_time')
                ->orderBy('g.official_code')
                ->get([
                    'sch.id', 'sch.exam_date', 'sch.start_time', 'sch.end_time', 'sch.meeting_url',
                    'sub.ta_group_id', 'sub.status as submission_status',
                    'g.official_code', 'g.current_title', 'gl.role',
                    'st.name as stage_name', 'r.name as room_name',
                ]);
        } catch (Throwable) {
            return []; // tabel M07 belum tersedia (mis. kontrak fake) → empty state
        }

        // Satu baris per jadwal; bila dosen memegang dua peran pada kelompok yang sama, ambil peran utama.
        $rows = $rows->sortBy(fn (object $r): int => (int) array_search($r->role, self::ROLE_ORDER, true))
            ->unique('id')
            ->sortBy(fn (object $r): string => $r->exam_date.' '.$r->start_time.' '.$r->official_code)
            ->values();

        if ($rows->isEmpty()) {
            return [];
        }

        $groupIds = $rows->pluck('ta_group_id')->map(fn ($id): int => (int) $id)->unique()->values()->all();
        $members = $this->membersByGroup($groupIds);
        $lecturers = $this->lecturersByGroup($groupIds);
        $today = ($today ?? CarbonImmutable::now(StudentScheduleService::ZONE))->startOfDay();

        return $rows->map(function (object $row) use ($members, $lecturers, $today): LecturerScheduleRow {
            $groupId = (int) $row->ta_group_id;
            $date = CarbonImmutable::parse((string) $row->exam_date, StudentScheduleService::ZONE)->startOfDay();
            $done = $row->submission_status === 'completed' || $date->lessThan($today);
            $names = $lecturers[$groupId] ?? [];

            return new LecturerScheduleRow(
                scheduleId: (int) $row->id,
                groupId: $groupId,
                groupCode: (string) $row->official_code,
                groupTitle: $row->current_title !== null && $row->current_title !== '' ? (string) $row->current_title : null,
                stageName: (string) ($row->stage_name ?? 'Seminar/Sidang'),
                examDate: $date,
                timeLabel: StudentScheduleService::timeLabel((string) $row->start_time, $row->end_time !== null ? (string) $row->end_time : null),
                room: $row->room_name !== null ? (string) $row->room_name : null,
                meetingUrl: $row->meeting_url !== null && $row->meeting_url !== '' ? (string) $row->meeting_url : null,
                status: $done ? LecturerScheduleRow::STATUS_DONE : LecturerScheduleRow::STATUS_SCHEDULED,
                role: (string) $row->role,
                roleLabel: self::ROLE_LABELS[$row->role] ?? (string) $row->role,
                members: $members[$groupId] ?? [],
                supervisors: array_values(array_filter([$names['supervisor_1'] ?? null, $names['supervisor_2'] ?? null])),
                examiner1: $names['examiner_1'] ?? null,
                examiner2: $names['examiner_2'] ?? null,
                fileCount: self::DEFENSE_FILE_COUNT,
            );
        })->values()->all();
    }

    /**
     * Baris contoh untuk ?simulasi= (hanya local/testing):
     * sempro (3 jadwal Seminar Proposal) · keempat (6 jadwal pada empat kegiatan) · kosong (empty state).
     * Null bila skenario tidak dikenal.
     *
     * @return list<LecturerScheduleRow>|null
     */
    public function sampleRows(string $scenario): ?array
    {
        $scenario = strtolower(trim($scenario));
        $s = LecturerScheduleRow::STATUS_SCHEDULED;
        $d = LecturerScheduleRow::STATUS_DONE;

        return match ($scenario) {
            'kosong' => [],
            'sempro' => [
                $this->sample('TAIF-11', 'sempro', $s),
                $this->sample('TAIF-1', 'sempro', $s),
                $this->sample('TAIF-7', 'sempro', $s),
            ],
            'keempat', 'semua' => [
                $this->sample('TAIF-11', 'sempro', $s),
                $this->sample('TAIF-1', 'sempro', $d),
                $this->sample('TAIF-7', 'sempro', $s),
                $this->sample('TAIF-1', 'ta1', $d),
                $this->sample('TAIF-1', 'semhas', $d),
                $this->sample('TAIF-1', 'ta2', $s),
            ],
            default => null,
        };
    }

    /**
     * Kelompok contoh (HTML v6): TAIF-1 dibimbing Dr. Rosni Panjaitan sebagai Pembimbing 1 (Ketua Sidang),
     * TAIF-7 sebagai Pembimbing 1, TAIF-11 diuji sebagai Penguji 1 (Ketua Penguji).
     *
     * @var array<string, array{title: string, role: string, roleLabel: string, time: array{string, string}, room: string, zoom: ?string, members: list<array{name: string, nim: string}>, supervisors: list<string>, examiners: array{string, string}}>
     */
    private const SAMPLE_GROUPS = [
        'TAIF-1' => [
            'title' => 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE',
            'role' => 'supervisor_1', 'roleLabel' => 'Pembimbing 1 · Ketua Sidang',
            'time' => ['13:00', '15:00'], 'room' => 'GD421', 'zoom' => null,
            'members' => [
                ['name' => 'Nadia Siregar', 'nim' => '11322001'],
                ['name' => 'Yosua Hutapea', 'nim' => '11322015'],
                ['name' => 'Grace Simanjuntak', 'nim' => '11322027'],
            ],
            'supervisors' => StudentScheduleService::SAMPLE_SUPERVISORS,
            'examiners' => [StudentScheduleService::SAMPLE_EXAMINER_1, StudentScheduleService::SAMPLE_EXAMINER_2],
        ],
        'TAIF-7' => [
            'title' => 'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
            'role' => 'supervisor_1', 'roleLabel' => 'Pembimbing 1',
            'time' => ['08:00', '10:00'], 'room' => 'GD413', 'zoom' => 'https://zoom.us/j/8123456707',
            'members' => [
                ['name' => 'Tiur Simbolon', 'nim' => '11322009'],
                ['name' => 'Kevin Situmorang', 'nim' => '11322017'],
                ['name' => 'Clara Simanjuntak', 'nim' => '11322031'],
            ],
            'supervisors' => ['Dr. Rosni Panjaitan, M.T.', 'Andreas Hutabarat, S.T., M.Eng.'],
            'examiners' => ['Samuel Pardede, S.T., M.Kom.', 'Maria Tambunan, S.Kom., M.Kom.'],
        ],
        'TAIF-11' => [
            'title' => 'Optimasi Rute Angkutan Kota Balige',
            'role' => 'examiner_1', 'roleLabel' => 'Penguji 1 · Ketua Penguji',
            'time' => ['08:00', '10:00'], 'room' => 'GD512', 'zoom' => 'https://zoom.us/j/8123456711',
            'members' => [
                ['name' => 'Daniel Napitupulu', 'nim' => '11322006'],
                ['name' => 'Sarah Manurung', 'nim' => '11322007'],
                ['name' => 'Rafael Sinaga', 'nim' => '11322008'],
            ],
            'supervisors' => ['Andreas Hutabarat, S.T., M.Eng.', 'Maria Tambunan, S.Kom., M.Kom.'],
            'examiners' => ['Dr. Rosni Panjaitan, M.T.', 'Jaya Santoso, S.Si., M.Si.'],
        ],
    ];

    /** Tanggal contoh di luar tahap TAIF-1 (TAIF-1 memakai StudentScheduleService::SAMPLE_STAGES). */
    private const SAMPLE_OTHER_DATES = ['TAIF-7' => '2027-01-12', 'TAIF-11' => '2027-01-11'];

    private function sample(string $code, string $stageKey, string $status): LecturerScheduleRow
    {
        $g = self::SAMPLE_GROUPS[$code];
        $stage = StudentScheduleService::SAMPLE_STAGES[$stageKey];

        return new LecturerScheduleRow(
            scheduleId: null,
            groupId: $this->sampleGroupId($code),
            groupCode: $code,
            groupTitle: $g['title'],
            stageName: $stage['name'],
            examDate: StudentScheduleService::at(self::SAMPLE_OTHER_DATES[$code] ?? $stage['exam']),
            timeLabel: StudentScheduleService::timeLabel($g['time'][0], $g['time'][1]),
            room: $g['room'],
            meetingUrl: $g['zoom'] ?? $stage['zoom'],
            status: $status,
            role: $g['role'],
            roleLabel: $g['roleLabel'],
            members: $g['members'],
            supervisors: $g['supervisors'],
            examiner1: $g['examiners'][0],
            examiner2: $g['examiners'][1],
            fileCount: self::DEFENSE_FILE_COUNT,
        );
    }

    /** Id kelompok contoh: kelompok seeder dengan kode resmi yang sama bila ada, selain itu angka pada kode. */
    private function sampleGroupId(string $code): int
    {
        try {
            $id = DB::table('ta_groups')->where('official_code', $code)->value('id');
        } catch (Throwable) {
            $id = null;
        }

        return $id !== null ? (int) $id : (int) substr($code, strrpos($code, '-') + 1);
    }

    /**
     * @param  list<int>  $groupIds
     * @return array<int, list<array{name: string, nim: string}>>
     */
    private function membersByGroup(array $groupIds): array
    {
        $out = [];
        foreach (DB::table('group_members as m')
            ->join('users as u', 'u.id', '=', 'm.student_id')
            ->whereIn('m.ta_group_id', $groupIds)
            ->where('m.is_active', true)
            ->orderBy('u.username')
            ->get(['m.ta_group_id', 'u.name', 'u.username']) as $m) {
            $out[(int) $m->ta_group_id][] = ['name' => (string) $m->name, 'nim' => (string) $m->username];
        }

        return $out;
    }

    /**
     * @param  list<int>  $groupIds
     * @return array<int, array<string, string>> peran → nama dosen aktif
     */
    private function lecturersByGroup(array $groupIds): array
    {
        $out = [];
        foreach (DB::table('group_lecturers as gl')
            ->join('users as u', 'u.id', '=', 'gl.lecturer_id')
            ->whereIn('gl.ta_group_id', $groupIds)
            ->where('gl.is_active', true)
            ->orderBy('gl.id')
            ->get(['gl.ta_group_id', 'gl.role', 'u.name']) as $l) {
            $out[(int) $l->ta_group_id][(string) $l->role] ??= (string) $l->name;
        }

        return $out;
    }
}
