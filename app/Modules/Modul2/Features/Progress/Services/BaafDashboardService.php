<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Data Dashboard BAAF / Ringkasan Asesmen (Figma "PERUBAHAN · HTML v6" B04) untuk seluruh prodi FITE.
 *
 * - Kelompok siap dijadwalkan : pengajuan siap dijadwalkan (atau jadwalnya belum terbit) tanpa jadwal terbit.
 * - Artefak menunggu verifikasi: butir artefak akhir berstatus 'uploaded'.
 * - Surat siap diterbitkan     : mahasiswa dengan nilai akhir TA-II terbit yang belum punya surat kelulusan.
 * - Jadwal terbit              : assessment_schedules berstatus 'published', terbaru lebih dulu.
 */
final class BaafDashboardService
{
    private const SCHEDULE_LIMIT = 10;

    /** Status pengajuan yang tidak lagi menunggu penjadwalan. */
    private const CLOSED_SUBMISSION_STATUSES = ['rejected', 'gate_failed', 'completed', 'retake_required'];

    /**
     * @return array{readyToSchedule: int, artifactsPending: int, lettersReady: int}
     */
    public function kpis(): array
    {
        return [
            'readyToSchedule' => $this->safeCount(fn (): int => $this->countReadyToSchedule()),
            'artifactsPending' => $this->safeCount(
                fn (): int => DB::table('final_artifacts')->where('status', 'uploaded')->count(),
            ),
            'lettersReady' => $this->safeCount(fn (): int => $this->countLettersReady()),
        ];
    }

    /**
     * Jadwal seminar/sidang yang sudah terbit.
     *
     * @return list<array{waktu: string, kegiatan: string}>
     */
    public function publishedSchedules(): array
    {
        try {
            $rows = DB::table('assessment_schedules as sch')
                ->join('assessment_submissions as sub', 'sub.id', '=', 'sch.assessment_submission_id')
                ->join('ta_groups as g', 'g.id', '=', 'sub.ta_group_id')
                ->leftJoin('stages as st', 'st.id', '=', 'sub.stage_id')
                ->leftJoin('rooms as r', 'r.id', '=', 'sch.room_id')
                ->where('sch.status', 'published')
                ->orderByDesc('sch.exam_date')
                ->orderByDesc('sch.start_time')
                ->limit(self::SCHEDULE_LIMIT)
                ->get(['sch.exam_date', 'sch.start_time', 'sch.end_time', 'sch.meeting_url', 'r.name as room_name', 'g.official_code', 'st.name as stage_name']);
        } catch (Throwable) {
            return [];
        }

        return $rows->map(fn (object $row): array => [
            'waktu' => $this->formatWaktu(
                (string) $row->exam_date,
                (string) $row->start_time,
                $row->end_time !== null ? (string) $row->end_time : null,
                $row->room_name !== null ? (string) $row->room_name : null,
                $row->meeting_url !== null ? (string) $row->meeting_url : null,
            ),
            'kegiatan' => $row->official_code.' · '.($row->stage_name ?? 'Seminar/Sidang'),
        ])->values()->all();
    }

    /**
     * Data contoh sesuai Figma B04 untuk pratinjau lokal (?simulasi=contoh).
     *
     * @return array{today: CarbonImmutable, kpis: array{readyToSchedule: int, artifactsPending: int, lettersReady: int}, schedules: list<array{waktu: string, kegiatan: string}>}
     */
    public function sample(): array
    {
        return [
            'today' => CarbonImmutable::create(2027, 1, 4, 8, 0, 0, 'Asia/Jakarta'),
            'kpis' => ['readyToSchedule' => 0, 'artifactsPending' => 0, 'lettersReady' => 0],
            'schedules' => [
                ['waktu' => $this->formatWaktu('2027-01-12', '08:00', '10:00', 'GD421', null), 'kegiatan' => 'TAIF-7 · Seminar Proposal'],
                ['waktu' => $this->formatWaktu('2027-01-11', '10:00', '12:00', 'GD422', null), 'kegiatan' => 'TAIF-8 · Seminar Proposal'],
                ['waktu' => $this->formatWaktu('2027-01-11', '08:00', '10:00', 'GD421', null), 'kegiatan' => 'TAIF-11 · Seminar Proposal'],
            ],
        ];
    }

    /**
     * Contoh: "Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421".
     */
    public function formatWaktu(string $examDate, string $startTime, ?string $endTime, ?string $roomName, ?string $meetingUrl): string
    {
        $date = CarbonImmutable::parse($examDate, 'Asia/Jakarta')->locale('id')->translatedFormat('l, j M Y');
        $start = str_replace(':', '.', substr($startTime, 0, 5));
        $time = $endTime !== null ? $start.'–'.str_replace(':', '.', substr($endTime, 0, 5)).' WIB' : "{$start} WIB";

        $venue = match (true) {
            $roomName !== null && $roomName !== '' => $roomName,
            $meetingUrl !== null && $meetingUrl !== '' => 'Daring (Zoom)',
            default => 'Ruang belum ditetapkan',
        };

        return "{$date} · {$time} · {$venue}";
    }

    private function countReadyToSchedule(): int
    {
        return DB::table('assessment_submissions as sub')
            ->whereNotIn('sub.status', self::CLOSED_SUBMISSION_STATUSES)
            ->where(fn ($q) => $q
                ->where('sub.status', 'ready_to_schedule')
                ->orWhereExists(fn ($e) => $e->select(DB::raw(1))->from('assessment_schedules as s')
                    ->whereColumn('s.assessment_submission_id', 'sub.id')
                    ->where('s.status', '!=', 'published')))
            ->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('assessment_schedules as p')
                ->whereColumn('p.assessment_submission_id', 'sub.id')
                ->where('p.status', 'published'))
            ->distinct()
            ->count('sub.ta_group_id');
    }

    private function countLettersReady(): int
    {
        return DB::table('final_grades as fg')
            ->where('fg.status', 'published')
            ->where('fg.phase', 'ta_2')
            ->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('graduation_letters as gl')
                ->whereColumn('gl.student_id', 'fg.student_id')
                ->whereColumn('gl.ta_group_id', 'fg.ta_group_id'))
            ->distinct()
            ->count('fg.student_id');
    }

    /**
     * @param  callable(): int  $count
     */
    private function safeCount(callable $count): int
    {
        try {
            return $count();
        } catch (Throwable) {
            return 0; // angka ringkasan tidak boleh menggagalkan halaman
        }
    }
}
