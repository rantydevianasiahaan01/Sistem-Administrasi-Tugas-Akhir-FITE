<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Services;

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Fakes\FakeGroupAccessGate;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Data Dashboard Dosen (/ringkasan-asesmen, route m2.overview untuk peran Dosen).
 *
 * Menggabungkan peran pembimbing dan penguji per kelompok dalam satu akun dosen:
 * - 4 KPI: Anak bimbingan (kelompok), Anak penguji (kegiatan), Approval menunggu, Berita acara perlu dikonfirmasi.
 * - Perlu tindakan: antrean approval pengajuan (Pembimbing 1) & konfirmasi berita acara sidang (Pembimbing 2 / Penguji 1 / Penguji 2).
 * - Sebagai pembimbing: kelompok bimbingan yang sudah dipublikasikan beserta tahap & status/jadwal.
 * - Sebagai penguji: kegiatan kelompok uji; tautan Ruang Ujian hanya terbuka setelah jadwal terbit (isolasi M06).
 */
final class LecturerDashboardService
{
    private const SUPERVISOR_ROLE_LABELS = [
        'supervisor_1' => 'Pembimbing 1',
        'supervisor_2' => 'Pembimbing 2',
    ];

    private const EXAMINER_ROLE_LABELS = [
        'examiner_1' => 'Penguji 1 (Ketua)',
        'examiner_2' => 'Penguji 2 (Anggota)',
    ];

    public function __construct(
        private readonly GroupAccessGate $groupAccess,
        private readonly ExaminerAssignmentService $examiners,
        private readonly ConfigurationReader $configurations,
        private readonly SubmissionStore $submissionStore,
    ) {}

    /**
     * @return array{
     *     kpis: array{supervisedGroups: int, examinedActivities: int, pendingApprovals: int, pendingMinutes: int},
     *     actions: list<array{type: string, groupCode: string, roleLabel: string, title: string, meta: string, actionLabel: string, url: string}>,
     *     supervisedGroups: list<array{groupId: int, groupCode: string, roleLabel: string, title: string, meta: string, url: ?string}>,
     *     examinedActivities: list<array{groupId: int, groupCode: string, roleKey: string, roleLabel: string, title: string, meta: string, roomUrl: ?string}>,
     *     todayLabel: string,
     *     simulated: bool
     * }
     */
    public function forUser(User $user, string $simulasi = ''): array
    {
        $scenario = app()->environment(['local', 'testing']) ? strtolower(trim($simulasi)) : '';

        if ($scenario === 'penguji2') {
            return $this->samplePenguji2();
        }

        if ($scenario === 'kosong') {
            return $this->emptySimulated();
        }

        [$lecturerId, $gate] = $this->resolveEffectiveLecturer($user);
        $candidateSummaries = $this->candidateGroupSummaries($lecturerId, $gate);

        $supervisedGroups = [];
        $primarySupervisedSummaries = [];
        $examinedSummaries = [];

        foreach ($candidateSummaries as $groupId => $summary) {
            if (! $summary->supervisorsPublished) {
                continue;
            }

            $supervisorRole = $this->resolveSupervisorRole($gate, $groupId, $lecturerId);
            if ($supervisorRole !== null) {
                $supervisedGroups[] = $this->buildSupervisedGroupItem($summary, $supervisorRole);
                if ($supervisorRole === 'supervisor_1') {
                    $primarySupervisedSummaries[$groupId] = $summary;
                }
            }

            $examinerRole = $this->resolveExaminerRole($gate, $groupId, $lecturerId);
            if ($examinerRole !== null) {
                $examinedSummaries[] = ['summary' => $summary, 'roleKey' => $examinerRole];
            }
        }

        $examinedActivities = [];
        foreach ($examinedSummaries as $entry) {
            foreach ($this->buildExaminedActivityItems($entry['summary'], $entry['roleKey']) as $activity) {
                $examinedActivities[] = $activity;
            }
        }

        $approvalActions = $this->resolvePendingApprovalActions($primarySupervisedSummaries);
        $minutesActions = $this->resolvePendingMinutesActions($lecturerId);
        $actions = [...$approvalActions, ...$minutesActions];

        $today = CarbonImmutable::now('Asia/Jakarta');

        return [
            'kpis' => [
                'supervisedGroups' => count($supervisedGroups),
                'examinedActivities' => count($examinedActivities),
                'pendingApprovals' => count($approvalActions),
                'pendingMinutes' => count($minutesActions),
            ],
            'actions' => $actions,
            'supervisedGroups' => $supervisedGroups,
            'examinedActivities' => $examinedActivities,
            'todayLabel' => $today->locale('id')->translatedFormat('l, j F Y'),
            'simulated' => false,
        ];
    }

    /**
     * Contoh format: "Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421".
     */
    public function formatWaktu(
        string $examDate,
        string $startTime,
        ?string $endTime,
        ?string $roomName,
        ?string $meetingUrl,
    ): string {
        $date = CarbonImmutable::parse($examDate, 'Asia/Jakarta')->locale('id')->translatedFormat('l, j M Y');
        $start = str_replace(':', '.', substr($startTime, 0, 5));
        $time = $endTime !== null && $endTime !== ''
            ? $start.'–'.str_replace(':', '.', substr($endTime, 0, 5)).' WIB'
            : "{$start} WIB";

        $venue = match (true) {
            $roomName !== null && $roomName !== '' => $roomName,
            $meetingUrl !== null && $meetingUrl !== '' => 'Daring (Zoom)',
            default => 'Ruang belum ditetapkan',
        };

        return "{$date} · {$time} · {$venue}";
    }

    /**
     * Preset simulasi ?simulasi=penguji2 sesuai screenshot "Pengajuan berjalan (pantau).png".
     *
     * @return array{
     *     kpis: array{supervisedGroups: int, examinedActivities: int, pendingApprovals: int, pendingMinutes: int},
     *     actions: list<never>,
     *     supervisedGroups: list<never>,
     *     examinedActivities: list<array{groupId: int, groupCode: string, roleKey: string, roleLabel: string, title: string, meta: string, roomUrl: ?string}>,
     *     todayLabel: string,
     *     simulated: bool
     * }
     */
    private function samplePenguji2(): array
    {
        $today = CarbonImmutable::create(2027, 1, 6, 8, 0, 0, 'Asia/Jakarta');
        $taif7Waktu = $this->formatWaktu('2027-01-12', '08:00', '10:00', 'GD421', null);
        $taif8Waktu = $this->formatWaktu('2027-01-11', '10:00', '12:00', 'GD422', null);

        return [
            'kpis' => [
                'supervisedGroups' => 0,
                'examinedActivities' => 2,
                'pendingApprovals' => 0,
                'pendingMinutes' => 0,
            ],
            'actions' => [],
            'supervisedGroups' => [],
            'examinedActivities' => [
                [
                    'groupId' => 0,
                    'groupCode' => 'TAIF-7',
                    'roleKey' => 'examiner_2',
                    'roleLabel' => self::EXAMINER_ROLE_LABELS['examiner_2'],
                    'title' => 'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
                    'meta' => "Seminar Proposal · Terjadwal · {$taif7Waktu}",
                    'roomUrl' => null,
                ],
                [
                    'groupId' => 0,
                    'groupCode' => 'TAIF-8',
                    'roleKey' => 'examiner_2',
                    'roleLabel' => self::EXAMINER_ROLE_LABELS['examiner_2'],
                    'title' => 'Prediksi Hasil Panen Padi Berbasis Data Cuaca',
                    'meta' => "Seminar Proposal · Terjadwal · {$taif8Waktu}",
                    'roomUrl' => null,
                ],
            ],
            'todayLabel' => $today->locale('id')->translatedFormat('l, j F Y'),
            'simulated' => true,
        ];
    }

    /**
     * Preset simulasi ?simulasi=kosong.
     *
     * @return array{
     *     kpis: array{supervisedGroups: int, examinedActivities: int, pendingApprovals: int, pendingMinutes: int},
     *     actions: list<never>,
     *     supervisedGroups: list<never>,
     *     examinedActivities: list<never>,
     *     todayLabel: string,
     *     simulated: bool
     * }
     */
    private function emptySimulated(): array
    {
        $today = CarbonImmutable::create(2027, 1, 6, 8, 0, 0, 'Asia/Jakarta');

        return [
            'kpis' => [
                'supervisedGroups' => 0,
                'examinedActivities' => 0,
                'pendingApprovals' => 0,
                'pendingMinutes' => 0,
            ],
            'actions' => [],
            'supervisedGroups' => [],
            'examinedActivities' => [],
            'todayLabel' => $today->locale('id')->translatedFormat('l, j F Y'),
            'simulated' => true,
        ];
    }

    /**
     * @return array{0: int, 1: GroupAccessGate}
     */
    private function resolveEffectiveLecturer(User $user): array
    {
        $userId = (int) $user->id;

        try {
            if ($this->groupAccess->summariesFor($userId) !== []) {
                return [$userId, $this->groupAccess];
            }
        } catch (Throwable) {
            // Lanjut ke fallback demo lokal bila diperlukan.
        }

        if (app()->environment('local') && strtolower((string) $user->username) === 'dosen.demo') {
            try {
                if ($this->groupAccess->summariesFor(SampleData::D1) !== []) {
                    return [SampleData::D1, $this->groupAccess];
                }
            } catch (Throwable) {
                // Gunakan FakeGroupAccessGate bila database lokal belum di-seed.
            }

            return [SampleData::D1, new FakeGroupAccessGate];
        }

        return [$userId, $this->groupAccess];
    }

    /**
     * @return array<int, GroupSummary>
     */
    private function candidateGroupSummaries(int $lecturerId, GroupAccessGate $gate): array
    {
        $summaries = [];

        try {
            foreach ($gate->summariesFor($lecturerId) as $summary) {
                $summaries[$summary->id] = $summary;
            }
        } catch (Throwable) {
            // Abaikan bila tabel belum siap.
        }

        if (config('modul1.contracts') === 'fake') {
            foreach (array_keys(SampleData::GROUPS) as $groupId) {
                if (! isset($summaries[$groupId])) {
                    try {
                        $summaries[$groupId] = $gate->summary($groupId);
                    } catch (Throwable) {
                        continue;
                    }
                }
            }
        }

        ksort($summaries);

        return $summaries;
    }

    private function resolveSupervisorRole(GroupAccessGate $gate, int $groupId, int $lecturerId): ?string
    {
        try {
            if ($gate->isPrimarySupervisor($groupId, $lecturerId)) {
                return 'supervisor_1';
            }

            if ($gate->isSecondarySupervisor($groupId, $lecturerId)) {
                return 'supervisor_2';
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    private function resolveExaminerRole(GroupAccessGate $gate, int $groupId, int $lecturerId): ?string
    {
        try {
            $current = $this->examiners->current($groupId);
            if ($current !== null) {
                if ($current->examiner1Id === $lecturerId) {
                    return 'examiner_1';
                }

                if ($current->examiner2Id === $lecturerId) {
                    return 'examiner_2';
                }

                return null;
            }
        } catch (Throwable) {
            // Fallback ke pemeriksaan peran lewat GroupAccessGate.
        }

        try {
            foreach ($gate->rolesIn($groupId, $lecturerId) as $role) {
                if ($role === GroupRole::Examiner1) {
                    return 'examiner_1';
                }

                if ($role === GroupRole::Examiner2) {
                    return 'examiner_2';
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    /**
     * @return array{groupId: int, groupCode: string, roleLabel: string, title: string, meta: string, url: ?string}
     */
    private function buildSupervisedGroupItem(GroupSummary $summary, string $roleKey): array
    {
        $stages = $this->stageMapForGroup($summary);
        $defaultStageId = array_key_first($stages) ?? SampleData::STAGE_SEMPRO;
        $defaultStageName = $stages[$defaultStageId] ?? 'Seminar Proposal';

        $dbSchedule = $this->latestDatabaseSubmissionAndSchedule($summary->id, $stages);
        $stageId = $dbSchedule['stageId'] ?? ($this->submissionStore->activeStageOverride($summary->id) ?? $defaultStageId);
        $stageName = $stages[$stageId] ?? ($dbSchedule['stageName'] ?? $defaultStageName);
        $storeRecord = $this->submissionStore->find($summary->id, $stageId);

        $url = null;

        if ($dbSchedule !== null && $dbSchedule['publishedScheduleId'] !== null && $dbSchedule['waktu'] !== null) {
            $meta = "{$stageName} · {$dbSchedule['statusLabel']} · {$dbSchedule['waktu']}";
            $url = route('m2.exam-room.show', ['schedule' => $dbSchedule['publishedScheduleId'], 'tab' => 'berkas']);
        } elseif ($storeRecord !== null) {
            $statusLabel = $this->storeSubmissionStatusLabel($storeRecord->status);
            $meta = "{$stageName} · {$statusLabel}";
            if ($roleKey === 'supervisor_1' && $storeRecord->status === SubmissionStatus::PendingSupervisor) {
                $url = route('m2.submissions.approvals', ['tahap' => $stageId, 'kelompok' => $summary->id]);
            }
        } elseif ($dbSchedule !== null) {
            $meta = "{$stageName} · {$dbSchedule['statusLabel']}";
            if ($roleKey === 'supervisor_1' && $dbSchedule['isPendingSupervisor']) {
                $url = route('m2.submissions.approvals', ['tahap' => $stageId, 'kelompok' => $summary->id]);
            }
        } else {
            $meta = "{$stageName} · Siap diajukan";
        }

        if ($url === null && Route::has('m1.groups.workspace')) {
            $url = route('m1.groups.workspace', ['group' => $summary->id]);
        }

        return [
            'groupId' => $summary->id,
            'groupCode' => $summary->officialCode,
            'roleLabel' => self::SUPERVISOR_ROLE_LABELS[$roleKey],
            'title' => $summary->currentTitle ?? 'Judul belum ditetapkan',
            'meta' => $meta,
            'url' => $url,
        ];
    }

    /**
     * Daftar kegiatan pengujian untuk satu kelompok.
     * Bila kelompok sudah memiliki jadwal terbit, tiap jadwal terbit memiliki tautan ke Ruang Ujian.
     * Bila kelompok belum dijadwalkan (mis. baru ditetapkan atau baru mengajukan pada M06), roomUrl = null.
     *
     * @return list<array{groupId: int, groupCode: string, roleKey: string, roleLabel: string, title: string, meta: string, roomUrl: ?string}>
     */
    private function buildExaminedActivityItems(GroupSummary $summary, string $roleKey): array
    {
        $stages = $this->stageMapForGroup($summary);
        $roleLabel = self::EXAMINER_ROLE_LABELS[$roleKey];
        $title = $summary->currentTitle ?? 'Judul belum ditetapkan';

        $publishedSchedules = $this->publishedSchedulesForGroup($summary->id, $stages);
        if ($publishedSchedules !== []) {
            $items = [];
            foreach ($publishedSchedules as $sch) {
                $items[] = [
                    'groupId' => $summary->id,
                    'groupCode' => $summary->officialCode,
                    'roleKey' => $roleKey,
                    'roleLabel' => $roleLabel,
                    'title' => $title,
                    'meta' => "{$sch['stageName']} · {$sch['statusLabel']} · {$sch['waktu']}",
                    'roomUrl' => route('m2.exam-room.show', ['schedule' => $sch['scheduleId'], 'tab' => 'berkas']),
                ];
            }

            return $items;
        }

        $defaultStageId = array_key_first($stages) ?? SampleData::STAGE_SEMPRO;
        $defaultStageName = $stages[$defaultStageId] ?? 'Seminar Proposal';

        $dbSchedule = $this->latestDatabaseSubmissionAndSchedule($summary->id, $stages);
        $stageId = $dbSchedule['stageId'] ?? ($this->submissionStore->activeStageOverride($summary->id) ?? $defaultStageId);
        $stageName = $stages[$stageId] ?? ($dbSchedule['stageName'] ?? $defaultStageName);
        $storeRecord = $this->submissionStore->find($summary->id, $stageId);

        if ($storeRecord !== null) {
            $statusLabel = $this->storeSubmissionStatusLabel($storeRecord->status);
            $meta = "{$stageName} · {$statusLabel} · Belum dijadwalkan";
        } elseif ($dbSchedule !== null) {
            $meta = "{$stageName} · {$dbSchedule['statusLabel']} · Belum dijadwalkan";
        } else {
            $meta = "{$stageName} · Belum dijadwalkan";
        }

        return [[
            'groupId' => $summary->id,
            'groupCode' => $summary->officialCode,
            'roleKey' => $roleKey,
            'roleLabel' => $roleLabel,
            'title' => $title,
            'meta' => $meta,
            'roomUrl' => null,
        ]];
    }

    /**
     * Antrean approval pengajuan yang menunggu Pembimbing 1 (dari SubmissionStore maupun tabel assessment_submissions).
     *
     * @param  array<int, GroupSummary>  $primarySupervisedSummaries
     * @return list<array{type: string, groupCode: string, roleLabel: string, title: string, meta: string, actionLabel: string, url: string}>
     */
    private function resolvePendingApprovalActions(array $primarySupervisedSummaries): array
    {
        if ($primarySupervisedSummaries === []) {
            return [];
        }

        $actions = [];
        $seenKeys = [];

        $storeRecordsByGroup = [];
        foreach ($this->submissionStore->all() as $record) {
            if (isset($primarySupervisedSummaries[$record->groupId])) {
                $storeRecordsByGroup[$record->groupId][$record->stageId] = $record;
            }
        }

        foreach ($primarySupervisedSummaries as $groupId => $summary) {
            $stages = $this->stageMapForGroup($summary);

            /** @var array<int, AssessmentSubmissionRecord> $groupRecords */
            $groupRecords = $storeRecordsByGroup[$groupId] ?? [];
            foreach ($groupRecords as $stageId => $record) {
                $seenKeys["{$groupId}:{$stageId}"] = true;
                if ($record->status !== SubmissionStatus::PendingSupervisor) {
                    continue;
                }

                $stageName = $stages[$stageId] ?? 'Seminar Proposal';
                $actions[] = [
                    'type' => 'approval',
                    'groupCode' => $summary->officialCode,
                    'roleLabel' => self::SUPERVISOR_ROLE_LABELS['supervisor_1'],
                    'title' => "Persetujuan Layak/Siap Maju · {$stageName}",
                    'meta' => $summary->currentTitle ?? 'Judul belum ditetapkan',
                    'actionLabel' => 'Tinjau pengajuan',
                    'url' => route('m2.submissions.approvals', ['tahap' => $stageId, 'kelompok' => $groupId]),
                ];
            }
        }

        if (config('modul1.contracts') === 'fake') {
            return $actions;
        }

        try {
            $rows = DB::table('assessment_submissions as sub')
                ->leftJoin('stages as st', 'st.id', '=', 'sub.stage_id')
                ->whereIn('sub.ta_group_id', array_keys($primarySupervisedSummaries))
                ->orderByDesc('st.order') // tahap terjauh menurut urutan tahapan, bukan id
                ->orderByDesc('sub.attempt_no')
                ->get(['sub.ta_group_id', 'sub.stage_id', 'sub.attempt_no', 'sub.status', 'st.name as stage_name']);

            foreach ($rows as $row) {
                $groupId = (int) $row->ta_group_id;
                $stageId = (int) $row->stage_id;
                $key = "{$groupId}:{$stageId}";

                if (isset($seenKeys[$key])) {
                    continue;
                }
                $seenKeys[$key] = true;

                if (! in_array((string) $row->status, ['submitted', 'gate_passed'], true)) {
                    continue;
                }

                $summary = $primarySupervisedSummaries[$groupId];
                $stages = $this->stageMapForGroup($summary);
                $stageName = $row->stage_name !== null ? (string) $row->stage_name : ($stages[$stageId] ?? 'Seminar Proposal');

                $actions[] = [
                    'type' => 'approval',
                    'groupCode' => $summary->officialCode,
                    'roleLabel' => self::SUPERVISOR_ROLE_LABELS['supervisor_1'],
                    'title' => "Persetujuan Layak/Siap Maju · {$stageName}",
                    'meta' => $summary->currentTitle ?? 'Judul belum ditetapkan',
                    'actionLabel' => 'Tinjau pengajuan',
                    'url' => route('m2.submissions.approvals', ['tahap' => $stageId, 'kelompok' => $groupId]),
                ];
            }
        } catch (Throwable) {
            // Abaikan bila tabel pengajuan belum tersedia.
        }

        return $actions;
    }

    /**
     * Berita acara sidang versi terbaru yang menunggu konfirmasi dosen (Pembimbing 2, Penguji 1, atau Penguji 2).
     *
     * @return list<array{type: string, groupCode: string, roleLabel: string, title: string, meta: string, actionLabel: string, url: string}>
     */
    private function resolvePendingMinutesActions(int $lecturerId): array
    {
        if (config('modul1.contracts') === 'fake') {
            return [];
        }

        try {
            $rows = DB::table('minutes_submissions as ms')
                ->join('assessment_schedules as sch', 'sch.id', '=', 'ms.assessment_schedule_id')
                ->join('assessment_submissions as sub', 'sub.id', '=', 'sch.assessment_submission_id')
                ->join('ta_groups as g', 'g.id', '=', 'sub.ta_group_id')
                ->join('group_lecturers as gl', function ($join) use ($lecturerId): void {
                    $join->on('gl.ta_group_id', '=', 'sub.ta_group_id')
                        ->where('gl.lecturer_id', '=', $lecturerId)
                        ->where('gl.is_active', '=', true)
                        ->whereIn('gl.role', ['supervisor_2', 'examiner_1', 'examiner_2']);
                })
                ->leftJoin('stages as st', 'st.id', '=', 'sub.stage_id')
                ->whereNotExists(function ($q): void {
                    $q->select(DB::raw(1))
                        ->from('assessment_results as ar')
                        ->whereColumn('ar.assessment_schedule_id', 'sch.id');
                })
                ->whereNotExists(function ($q): void {
                    $q->select(DB::raw(1))
                        ->from('minutes_submissions as newer')
                        ->whereColumn('newer.assessment_schedule_id', 'ms.assessment_schedule_id')
                        ->whereColumn('newer.version', '>', 'ms.version');
                })
                ->whereNotExists(function ($q) use ($lecturerId): void {
                    $q->select(DB::raw(1))
                        ->from('minutes_confirmations as mc')
                        ->whereColumn('mc.minutes_submission_id', 'ms.id')
                        ->where(function ($inner) use ($lecturerId): void {
                            $inner->where('mc.lecturer_id', '=', $lecturerId)
                                ->orWhereColumn('mc.lecturer_role', 'gl.role');
                        });
                })
                ->orderBy('sch.exam_date')
                ->orderBy('g.official_code')
                ->get([
                    'sch.id as schedule_id',
                    'ms.minutes_number',
                    'ms.version',
                    'g.official_code',
                    'g.current_title',
                    'gl.role',
                    'st.name as stage_name',
                ]);
        } catch (Throwable) {
            return [];
        }

        $roleLabels = self::SUPERVISOR_ROLE_LABELS + self::EXAMINER_ROLE_LABELS;

        return $rows->unique('schedule_id')->map(function (object $row) use ($roleLabels): array {
            $stageName = $row->stage_name !== null ? (string) $row->stage_name : 'Seminar/Sidang';
            $role = (string) $row->role;
            $groupTitle = $row->current_title !== null && $row->current_title !== ''
                ? (string) $row->current_title
                : 'Judul belum ditetapkan';

            return [
                'type' => 'minutes',
                'groupCode' => (string) $row->official_code,
                'roleLabel' => $roleLabels[$role] ?? $role,
                'title' => "Konfirmasi Berita Acara · {$stageName}",
                'meta' => "{$groupTitle} · No. {$row->minutes_number}",
                'actionLabel' => 'Konfirmasi berita acara',
                'url' => route('m2.exam-room.show', ['schedule' => (int) $row->schedule_id, 'tab' => 'keputusan']),
            ];
        })->values()->all();
    }

    /**
     * @param  array<int, string>  $stages
     * @return list<array{scheduleId: int, stageName: string, statusLabel: string, waktu: string}>
     */
    private function publishedSchedulesForGroup(int $groupId, array $stages): array
    {
        if (config('modul1.contracts') === 'fake') {
            return [];
        }

        try {
            $rows = DB::table('assessment_schedules as sch')
                ->join('assessment_submissions as sub', 'sub.id', '=', 'sch.assessment_submission_id')
                ->leftJoin('stages as st', 'st.id', '=', 'sub.stage_id')
                ->leftJoin('rooms as r', 'r.id', '=', 'sch.room_id')
                ->where('sub.ta_group_id', $groupId)
                ->where('sch.status', 'published')
                ->orderBy('sch.exam_date')
                ->orderBy('sch.start_time')
                ->get([
                    'sch.id',
                    'sch.exam_date',
                    'sch.start_time',
                    'sch.end_time',
                    'sch.meeting_url',
                    'r.name as room_name',
                    'sub.stage_id',
                    'sub.status as submission_status',
                    'st.name as stage_name',
                ]);
        } catch (Throwable) {
            return [];
        }

        if ($rows->isEmpty()) {
            return [];
        }

        $closedScheduleIds = [];
        try {
            $closedScheduleIds = DB::table('assessment_results')
                ->whereIn('assessment_schedule_id', $rows->pluck('id')->all())
                ->pluck('assessment_schedule_id')
                ->map(fn ($id): int => (int) $id)
                ->flip()
                ->all();
        } catch (Throwable) {
            $closedScheduleIds = [];
        }

        return $rows->map(function (object $row) use ($stages, $closedScheduleIds): array {
            $scheduleId = (int) $row->id;
            $stageId = (int) $row->stage_id;
            $stageName = $row->stage_name !== null
                ? (string) $row->stage_name
                : ($stages[$stageId] ?? 'Seminar Proposal');
            $isClosed = isset($closedScheduleIds[$scheduleId]) || (string) $row->submission_status === 'completed';

            return [
                'scheduleId' => $scheduleId,
                'stageName' => $stageName,
                'statusLabel' => $isClosed ? 'Selesai' : 'Terjadwal',
                'waktu' => $this->formatWaktu(
                    examDate: (string) $row->exam_date,
                    startTime: (string) $row->start_time,
                    endTime: $row->end_time !== null ? (string) $row->end_time : null,
                    roomName: $row->room_name !== null ? (string) $row->room_name : null,
                    meetingUrl: $row->meeting_url !== null ? (string) $row->meeting_url : null,
                ),
            ];
        })->values()->all();
    }

    /**
     * @param  array<int, string>  $stages
     * @return array{stageId: int, stageName: string, publishedScheduleId: ?int, waktu: ?string, statusLabel: string, isPendingSupervisor: bool}|null
     */
    private function latestDatabaseSubmissionAndSchedule(int $groupId, array $stages): ?array
    {
        if (config('modul1.contracts') === 'fake') {
            return null;
        }

        try {
            $submission = DB::table('assessment_submissions as sub')
                ->leftJoin('stages as st', 'st.id', '=', 'sub.stage_id')
                ->where('sub.ta_group_id', $groupId)
                ->orderByDesc('st.order') // tahap terjauh menurut urutan tahapan, bukan id
                ->orderByDesc('sub.attempt_no')
                ->first(['sub.id', 'sub.stage_id', 'sub.status', 'st.name as stage_name']);

            if ($submission === null) {
                return null;
            }

            $stageId = (int) $submission->stage_id;
            $stageName = $submission->stage_name !== null
                ? (string) $submission->stage_name
                : ($stages[$stageId] ?? 'Seminar Proposal');
            $submissionStatus = (string) $submission->status;

            $schedule = DB::table('assessment_schedules as sch')
                ->leftJoin('rooms as r', 'r.id', '=', 'sch.room_id')
                ->where('sch.assessment_submission_id', $submission->id)
                ->orderByDesc('sch.id')
                ->first(['sch.id', 'sch.exam_date', 'sch.start_time', 'sch.end_time', 'sch.meeting_url', 'sch.status', 'r.name as room_name']);

            if ($schedule === null) {
                $statusLabel = match ($submissionStatus) {
                    'submitted', 'gate_passed' => 'Menunggu Pembimbing',
                    'supervisor_approved' => 'Menunggu Koordinator',
                    'ready_to_schedule' => 'Siap Dijadwalkan',
                    'rejected', 'gate_failed' => 'Ditolak',
                    'completed' => 'Selesai',
                    default => 'Diproses',
                };

                return [
                    'stageId' => $stageId,
                    'stageName' => $stageName,
                    'publishedScheduleId' => null,
                    'waktu' => null,
                    'statusLabel' => $statusLabel,
                    'isPendingSupervisor' => in_array($submissionStatus, ['submitted', 'gate_passed'], true),
                ];
            }

            $scheduleId = (int) $schedule->id;
            $scheduleStatus = (string) $schedule->status;
            $isClosed = DB::table('assessment_results')->where('assessment_schedule_id', $scheduleId)->exists()
                || $submissionStatus === 'completed';

            if ($scheduleStatus === 'published') {
                return [
                    'stageId' => $stageId,
                    'stageName' => $stageName,
                    'publishedScheduleId' => $scheduleId,
                    'waktu' => $this->formatWaktu(
                        examDate: (string) $schedule->exam_date,
                        startTime: (string) $schedule->start_time,
                        endTime: $schedule->end_time !== null ? (string) $schedule->end_time : null,
                        roomName: $schedule->room_name !== null ? (string) $schedule->room_name : null,
                        meetingUrl: $schedule->meeting_url !== null ? (string) $schedule->meeting_url : null,
                    ),
                    'statusLabel' => $isClosed ? 'Selesai' : 'Terjadwal',
                    'isPendingSupervisor' => false,
                ];
            }

            return [
                'stageId' => $stageId,
                'stageName' => $stageName,
                'publishedScheduleId' => null,
                'waktu' => null,
                'statusLabel' => 'Menunggu Ruang & Zoom BAAF',
                'isPendingSupervisor' => false,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function storeSubmissionStatusLabel(SubmissionStatus $status): string
    {
        return match ($status) {
            SubmissionStatus::PendingSupervisor => 'Menunggu Pembimbing',
            SubmissionStatus::PendingBaaf => 'Menunggu BAAF',
            SubmissionStatus::PendingCoordinator => 'Menunggu Koordinator',
            SubmissionStatus::Approved => 'Siap Dijadwalkan',
            SubmissionStatus::Rejected => 'Ditolak',
        };
    }

    /**
     * @return array<int, string>
     */
    private function stageMapForGroup(GroupSummary $summary): array
    {
        try {
            $snapshot = $this->configurations->snapshotForGroup($summary->id);
            $stages = $snapshot->stages;
            usort($stages, static fn ($a, $b): int => $a->order <=> $b->order);

            $map = [];
            foreach ($stages as $stage) {
                if ($stage->isActive) {
                    $map[$stage->id] = $stage->name;
                }
            }

            if ($map !== []) {
                return $map;
            }
        } catch (Throwable) {
            // Lanjut ke pembacaan tabel stages atau fallback SampleData.
        }

        if (config('modul1.contracts') !== 'fake') {
            try {
                $dbStages = DB::table('stages')
                    ->where('study_program_id', $summary->studyProgramId)
                    ->where('academic_period_id', $summary->periodId)
                    ->where('is_active', true)->whereNull('parent_stage_id') /* sub-tahap Modul 1 bukan kegiatan asesmen */
                    ->whereRaw('lower(name) <> ?', ['artefak akhir']) /* tahap checklist M11, bukan kegiatan asesmen */
                    ->orderBy('order')
                    ->pluck('name', 'id')
                    ->all();

                if ($dbStages !== []) {
                    $normalized = [];
                    foreach ($dbStages as $id => $name) {
                        $normalized[(int) $id] = (string) $name;
                    }

                    return $normalized;
                }
            } catch (Throwable) {
                // Fallback ke tahap bawaan SampleData.
            }
        }

        return [
            SampleData::STAGE_SEMPRO => 'Seminar Proposal',
            SampleData::STAGE_SIDANG => 'Sidang TA-II',
        ];
    }
}
