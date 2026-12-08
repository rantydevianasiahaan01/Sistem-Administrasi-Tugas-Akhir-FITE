<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Models\OnlineSession;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * F08.10: membaca jadwal terbit beserta daftar hadir, tautan Zoom, dan rekamannya, serta menyimpan tautan rekaman (online_sessions).
 * Tautan Zoom ditetapkan BAAF pada "Ruang & Tautan Zoom" (F07.2) dan dibaca dari assessment_schedules.meeting_url;
 * kelas ini tidak mengubahnya. Aturan tautan rekaman ada di OnlineSessionService.
 */
final class OnlineSessionWorkspace
{
    /** Batas jumlah jadwal pada halaman Daftar Hadir BAAF (terbaru dulu). */
    public const LIST_LIMIT = 50;

    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Jadwal terbit seluruh prodi, terbaru dulu, untuk halaman Daftar Hadir BAAF.
     *
     * @return list<array<string, mixed>>
     */
    public function schedules(): array
    {
        return $this->query()->where('s.status', 'published')->orderByDesc('s.exam_date')->orderByDesc('s.start_time')->orderByDesc('s.id')
            ->limit(self::LIST_LIMIT)->get()->map(fn (object $row): array => $this->present($row))->all();
    }

    /**
     * Satu jadwal terbit; null bila tidak ada atau belum terbit.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $scheduleId): ?array
    {
        $row = $this->query()->where('s.status', 'published')->where('s.id', $scheduleId)->first();

        return $row === null ? null : $this->present($row);
    }

    /** Pihak terkait sidang: anggota kelompok, pembimbing, penguji, Koordinator TA prodi, dan BAAF. */
    public function canView(array $schedule, User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }

        // Dosen dibaca dari penugasan kelompok (sama dengan resolver berkas daftar hadir), anggota lewat gate kelompok Modul 1.
        return $user->isBaaf()
            || $user->isCoordinatorOf($schedule['programId'])
            || DB::table('group_lecturers')->where('ta_group_id', $schedule['groupId'])->where('lecturer_id', $user->id)->where('is_active', true)->exists()
            || $this->gate->isMember($schedule['groupId'], $user->id);
    }

    /**
     * Simpan (atau kosongkan) tautan rekaman, lalu beri tahu mahasiswa, pembimbing, dan penguji bila rekaman baru tersedia.
     *
     * @param  array<string, mixed>  $schedule  hasil find()
     * @param  ?string  $recordingUrl  hasil OnlineSessionService::prepareRecording()
     */
    public function saveRecording(array $schedule, ?string $recordingUrl, int $updatedBy): void
    {
        OnlineSession::query()->updateOrCreate(
            ['assessment_schedule_id' => $schedule['scheduleId']],
            ['meeting_url' => $schedule['meetingUrl'], 'recording_url' => $recordingUrl, 'updated_by' => $updatedBy],
        );

        if ($recordingUrl === null || $recordingUrl === $schedule['recordingUrl']) {
            return;
        }

        $this->notifications->notifyGroup(
            $schedule['groupId'],
            [GroupRole::Member, GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor, GroupRole::Examiner1, GroupRole::Examiner2],
            new NotificationData(
                type: 'online_session_recording',
                title: 'Rekaman sidang daring tersedia',
                body: "{$schedule['stageName']} kelompok {$schedule['groupCode']}: rekaman sidang dapat dibuka.",
                routeName: 'm2.online-sessions.show',
                routeParams: ['schedule' => $schedule['scheduleId']],
                groupId: $schedule['groupId'],
                dedupeKey: "online-session-recording-{$schedule['scheduleId']}-".substr(sha1($recordingUrl), 0, 16),
            ),
        );
    }

    private function query(): Builder
    {
        return DB::table('assessment_schedules as s')
            ->join('assessment_submissions as a', 'a.id', '=', 's.assessment_submission_id')
            ->join('stages as t', 't.id', '=', 'a.stage_id')
            ->join('ta_groups as g', 'g.id', '=', 'a.ta_group_id')
            ->leftJoin('rooms as r', 'r.id', '=', 's.room_id')
            ->leftJoin('online_sessions as o', 'o.assessment_schedule_id', '=', 's.id')
            ->leftJoin('users as u', 'u.id', '=', 'o.updated_by')
            ->select([
                's.id', 's.exam_date', 's.start_time', 's.end_time', 's.meeting_url as scheduled_url',
                'a.ta_group_id', 'g.official_code', 'g.study_program_id', 't.name as stage_name', 'r.name as room_name',
                'o.recording_url', 'o.updated_at as session_updated_at', 'u.name as session_updated_by',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(object $row): array
    {
        $date = CarbonImmutable::parse((string) $row->exam_date, 'Asia/Jakarta');
        $jam = fn (?string $waktu): ?string => $waktu === null ? null : str_replace(':', '.', substr($waktu, 0, 5));
        $waktu = $jam($row->start_time).($row->end_time === null ? '' : '–'.$jam($row->end_time)).' WIB';

        $sheet = DB::table('attendance_sheets as h')->join('files as f', 'f.id', '=', 'h.file_id')
            ->where('h.assessment_schedule_id', $row->id)->orderByDesc('h.version')
            ->first(['h.version', 'h.file_id', 'h.uploaded_at', 'f.original_name']);

        return [
            'scheduleId' => (int) $row->id,
            'groupId' => (int) $row->ta_group_id,
            'programId' => (int) $row->study_program_id,
            'groupCode' => (string) $row->official_code,
            'stageName' => (string) $row->stage_name,
            'when' => $date->locale('id')->translatedFormat('l, j F Y').' · '.$waktu,
            'room' => $row->room_name,
            'isOnline' => $row->scheduled_url !== null,
            'examHeld' => $date->startOfDay()->lte(CarbonImmutable::now('Asia/Jakarta')->startOfDay()),
            'meetingUrl' => $row->scheduled_url,
            'recordingUrl' => $row->recording_url,
            'updatedAt' => $row->session_updated_at === null ? null : CarbonImmutable::parse((string) $row->session_updated_at),
            'updatedBy' => $row->session_updated_by,
            'attendance' => $sheet === null ? null : [
                'fileId' => (int) $sheet->file_id,
                'fileName' => (string) $sheet->original_name,
                'version' => (int) $sheet->version,
                'uploadedAt' => CarbonImmutable::parse((string) $sheet->uploaded_at),
            ],
        ];
    }
}
