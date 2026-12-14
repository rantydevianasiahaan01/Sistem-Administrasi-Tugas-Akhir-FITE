<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Scheduling\Services;

use App\Modules\Modul2\Features\Scheduling\Data\ScheduleCard;
use App\Modules\Modul2\Features\Scheduling\Data\SchedulingProgress;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Data penjadwalan seminar/sidang sisi Mahasiswa (M07):
 *  - kartu "Jadwal Seminar/Sidang" (assessment_schedules berstatus published milik kelompok),
 *  - posisi penjadwalan sebuah pengajuan (Menunggu Jadwal Koordinator / Menunggu Ruang & Zoom BAAF),
 *  - data contoh 4 tahap untuk pratinjau lokal (?simulasi=…) sesuai HTML v6 #/m2/mhs-ajuan & #/m2/mhs-jadwal.
 *
 * Hari & jam ditetapkan Koordinator TA; ruang dan tautan Zoom ditetapkan BAAF lalu dipublikasikan.
 */
final class StudentScheduleService
{
    public const ZONE = 'Asia/Jakarta';

    /** Urutan 4 kegiatan asesmen FITE. */
    public const STAGE_KEYS = ['sempro', 'ta1', 'semhas', 'ta2'];

    /** Nama contoh (HTML v6) untuk pratinjau. */
    public const SAMPLE_EXAMINER_1 = 'Samuel Pardede, S.T., M.Kom.';

    public const SAMPLE_EXAMINER_2 = 'Jaya Santoso, S.Si., M.Si.';

    public const SAMPLE_SUPERVISORS = ['Dr. Rosni Panjaitan, M.T.', 'Dr. Tiur Gultom, M.Sc.'];

    /**
     * Data contoh per tahap (waktu WIB).
     *
     * @var array<string, array{name: string, phase: string, submitted: string, supervisor: string, approved: string, timeSet: string, exam: string, zoom: string}>
     */
    public const SAMPLE_STAGES = [
        'sempro' => [
            'name' => 'Seminar Proposal', 'phase' => 'ta_1',
            'submitted' => '2027-01-04 09:12', 'supervisor' => '2027-01-06 10:05', 'approved' => '2027-01-07 10:40',
            'timeSet' => '2027-01-08 11:18', 'exam' => '2027-01-12', 'zoom' => 'https://zoom.us/j/8123456700',
        ],
        'ta1' => [
            'name' => 'Sidang TA-I', 'phase' => 'ta_1',
            'submitted' => '2027-02-08 09:12', 'supervisor' => '2027-02-10 10:05', 'approved' => '2027-02-11 10:40',
            'timeSet' => '2027-02-12 11:18', 'exam' => '2027-02-16', 'zoom' => 'https://zoom.us/j/8123456701',
        ],
        'semhas' => [
            'name' => 'Seminar Hasil', 'phase' => 'ta_2',
            'submitted' => '2027-04-19 13:24', 'supervisor' => '2027-04-21 14:02', 'approved' => '2027-04-22 15:36',
            'timeSet' => '2027-04-23 11:18', 'exam' => '2027-04-27', 'zoom' => 'https://zoom.us/j/8123456702',
        ],
        'ta2' => [
            'name' => 'Sidang TA-II', 'phase' => 'ta_2',
            'submitted' => '2027-05-31 13:24', 'supervisor' => '2027-06-02 14:02', 'approved' => '2027-06-03 15:36',
            'timeSet' => '2027-06-04 11:18', 'exam' => '2027-06-15', 'zoom' => 'https://zoom.us/j/8123456703',
        ],
    ];

    private const SAMPLE_ROOM = 'GD421';

    private const SAMPLE_START = '13:00';

    private const SAMPLE_END = '15:00';

    /**
     * Kunci tahap dari parameter URL (?tahap= / ?simulasi=): sempro|ta1|semhas|ta2, juga 1–4
     * dan ejaan lain yang umum (seminar-proposal, sidang-ta1, seminar-hasil, sidang-ta2).
     */
    public static function stageKey(string $value): ?string
    {
        $value = strtolower(trim($value));

        return match ($value) {
            'sempro', '1', 'seminar-proposal', 'proposal' => 'sempro',
            'ta1', 'ta-1', 'ta-i', '2', 'sidang-ta1', 'sidang-ta-1', 'sidang-ta-i' => 'ta1',
            'semhas', '3', 'seminar-hasil', 'hasil' => 'semhas',
            'ta2', 'ta-2', 'ta-ii', '4', 'sidang-ta2', 'sidang-ta-2', 'sidang-ta-ii' => 'ta2',
            default => null,
        };
    }

    public static function at(string $wib): CarbonImmutable
    {
        return CarbonImmutable::parse($wib, self::ZONE);
    }

    /** "13.00–15.00 WIB" */
    public static function timeLabel(string $start, ?string $end): string
    {
        $from = str_replace(':', '.', substr($start, 0, 5));

        return $end !== null && $end !== ''
            ? $from.'–'.str_replace(':', '.', substr($end, 0, 5)).' WIB'
            : "{$from} WIB";
    }

    /**
     * Kartu jadwal contoh untuk ?simulasi= pada halaman Jadwal:
     * sempro (1 kartu) · ta1 (2) · semhas (3) · ta2 (4) · kosong (empty state). Null bila skenario tidak dikenal.
     *
     * @return list<ScheduleCard>|null
     */
    public function sampleCards(string $scenario): ?array
    {
        $scenario = strtolower(trim($scenario));
        if ($scenario === 'kosong') {
            return [];
        }

        $key = self::stageKey($scenario);
        if ($key === null) {
            return null;
        }

        $cards = [];
        foreach (self::STAGE_KEYS as $stageKey) {
            $isCurrent = $stageKey === $key;
            $cards[] = $this->sampleCard($stageKey, $isCurrent ? ScheduleCard::STATUS_SCHEDULED : ScheduleCard::STATUS_DONE);
            if ($isCurrent) {
                break;
            }
        }

        return $cards;
    }

    public function sampleCard(string $stageKey, string $status): ScheduleCard
    {
        $s = self::SAMPLE_STAGES[$stageKey];

        return new ScheduleCard(
            stageName: $s['name'],
            examDate: self::at($s['exam']),
            timeLabel: self::timeLabel(self::SAMPLE_START, self::SAMPLE_END),
            room: self::SAMPLE_ROOM,
            meetingUrl: $s['zoom'],
            examiner1: self::SAMPLE_EXAMINER_1,
            examiner2: self::SAMPLE_EXAMINER_2,
            supervisors: self::SAMPLE_SUPERVISORS,
            status: $status,
        );
    }

    /** Posisi penjadwalan contoh: 'menunggu-jadwal' atau 'menunggu-baaf'. */
    public function sampleProgress(string $stageKey, bool $timeSet): SchedulingProgress
    {
        if (! $timeSet) {
            return SchedulingProgress::waitingCoordinator();
        }

        $s = self::SAMPLE_STAGES[$stageKey];

        return new SchedulingProgress(
            state: SchedulingProgress::WAITING_BAAF,
            examDate: self::at($s['exam']),
            timeLabel: self::timeLabel(self::SAMPLE_START, self::SAMPLE_END),
            timeSetAt: self::at($s['timeSet']),
        );
    }

    /**
     * Jadwal terbit milik kelompok (assessment_schedules.status = published), urut tanggal pelaksanaan.
     * Jadwal yang tanggalnya sudah lewat atau pengajuannya berstatus completed ditandai "Selesai".
     *
     * @param  list<string>  $supervisors
     * @return list<ScheduleCard>
     */
    public function publishedForGroup(int $groupId, ?string $examiner1, ?string $examiner2, array $supervisors, ?CarbonImmutable $today = null): array
    {
        try {
            $rows = DB::table('assessment_schedules as sch')
                ->join('assessment_submissions as sub', 'sub.id', '=', 'sch.assessment_submission_id')
                ->leftJoin('stages as st', 'st.id', '=', 'sub.stage_id')
                ->leftJoin('rooms as r', 'r.id', '=', 'sch.room_id')
                ->where('sub.ta_group_id', $groupId)
                ->where('sch.status', 'published')
                ->orderBy('sch.exam_date')
                ->orderBy('sch.start_time')
                ->get(['sch.exam_date', 'sch.start_time', 'sch.end_time', 'sch.meeting_url', 'sub.status as submission_status', 'st.name as stage_name', 'r.name as room_name']);
        } catch (Throwable) {
            return []; // tabel M07 belum tersedia (mis. kontrak fake) → empty state
        }

        $today = ($today ?? CarbonImmutable::now(self::ZONE))->startOfDay();

        return $rows->map(function (object $row) use ($examiner1, $examiner2, $supervisors, $today): ScheduleCard {
            $date = CarbonImmutable::parse((string) $row->exam_date, self::ZONE)->startOfDay();
            $done = $row->submission_status === 'completed' || $date->lessThan($today);

            return new ScheduleCard(
                stageName: (string) ($row->stage_name ?? 'Seminar/Sidang'),
                examDate: $date,
                timeLabel: self::timeLabel((string) $row->start_time, $row->end_time !== null ? (string) $row->end_time : null),
                room: $row->room_name !== null ? (string) $row->room_name : null,
                meetingUrl: $row->meeting_url !== null && $row->meeting_url !== '' ? (string) $row->meeting_url : null,
                examiner1: $examiner1,
                examiner2: $examiner2,
                supervisors: $supervisors,
                status: $done ? ScheduleCard::STATUS_DONE : ScheduleCard::STATUS_SCHEDULED,
            );
        })->values()->all();
    }

    /**
     * Posisi penjadwalan pengajuan kelompok pada tahap tertentu, dibaca dari assessment_schedules.
     * Tanpa baris jadwal → menunggu Koordinator; drafted/venue_set → menunggu BAAF; published → terbit.
     */
    public function progressFor(int $groupId, int $stageId): SchedulingProgress
    {
        try {
            $row = DB::table('assessment_schedules as sch')
                ->join('assessment_submissions as sub', 'sub.id', '=', 'sch.assessment_submission_id')
                ->leftJoin('rooms as r', 'r.id', '=', 'sch.room_id')
                ->where('sub.ta_group_id', $groupId)
                ->where('sub.stage_id', $stageId)
                ->orderByDesc('sub.attempt_no')
                ->orderByDesc('sub.cycle')
                ->first(['sch.status', 'sch.exam_date', 'sch.start_time', 'sch.end_time', 'sch.time_set_at', 'r.name as room_name']);
        } catch (Throwable) {
            $row = null;
        }

        if ($row === null) {
            return SchedulingProgress::waitingCoordinator();
        }

        return new SchedulingProgress(
            state: $row->status === 'published' ? SchedulingProgress::PUBLISHED : SchedulingProgress::WAITING_BAAF,
            examDate: CarbonImmutable::parse((string) $row->exam_date, self::ZONE),
            timeLabel: self::timeLabel((string) $row->start_time, $row->end_time !== null ? (string) $row->end_time : null),
            timeSetAt: $row->time_set_at !== null ? CarbonImmutable::parse((string) $row->time_set_at)->setTimezone(self::ZONE) : null,
            room: $row->room_name !== null ? (string) $row->room_name : null,
        );
    }
}
