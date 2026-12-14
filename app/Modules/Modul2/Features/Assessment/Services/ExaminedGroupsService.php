<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupMember;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\RoomReader;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\ExaminedGroupRow;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionStore;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Memuat daftar kelompok tempat dosen yang login ditetapkan sebagai penguji
 * beserta informasi peran, jadwal sidang, tahap/status, dan tautan Ruang Ujian (F08.1).
 */
final readonly class ExaminedGroupsService
{
    private const EXAMINER_ROLE_LABELS = [
        'examiner_1' => 'Penguji 1 · Ketua Penguji',
        'examiner_2' => 'Penguji 2 (Anggota)',
    ];

    private const SUPERVISOR_ROLE_LABELS = [
        'supervisor_1' => 'Pembimbing 1 (Utama)',
        'supervisor_2' => 'Pembimbing 2 (Pendamping)',
    ];

    public function __construct(
        private GroupAccessGate $groupAccess,
        private ExaminerAssignmentService $examiners,
        private ConfigurationReader $configurations,
        private RoomReader $rooms,
        private SubmissionStore $submissionStore,
    ) {}

    /**
     * Memastikan pengguna adalah akun Dosen aktif.
     *
     * @throws NotAuthorizedException
     */
    public function authorizeLecturer(?User $user): User
    {
        if (! $user instanceof User || ! $user->is_active || $user->account_type !== AccountType::Lecturer) {
            throw NotAuthorizedException::for('membuka halaman Anak Penguji');
        }

        return $user;
    }

    /**
     * Daftar kelompok penguji milik dosen yang login (mendukung simulasi browser di local/testing).
     *
     * @return list<ExaminedGroupRow>
     *
     * @throws NotAuthorizedException
     */
    public function forLecturer(User $user, string $simulasi = ''): array
    {
        $this->authorizeLecturer($user);

        if ($simulasi === 'kosong') {
            return [];
        }

        if ($simulasi === 'contoh') {
            return [$this->sampleTaif7Row()];
        }

        if ($simulasi === 'penguji2') {
            return $this->samplePenguji2Rows();
        }

        $actualRows = $this->resolveActualExaminedGroups($user);

        if ($simulasi === 'terisi') {
            return [...$this->buildSimulatedTerisiRows($user, $actualRows), $this->sampleTaif7Row()];
        }

        return $actualRows;
    }

    /**
     * Temuan demo 17 (halaman Anak Bimbingan): kelompok tempat dosen menjadi Pembimbing 1/2, dengan peran
     * dari Modul 1 dan tautan Ruang Ujian. Pembimbing dapat membuka ruang sebelum jadwal terbit
     * (Ruang Ujian per kelompok) untuk meninjau berkas pengajuan.
     *
     * @return list<ExaminedGroupRow>
     *
     * @throws NotAuthorizedException
     */
    public function supervisedFor(User $user): array
    {
        $this->authorizeLecturer($user);

        $rows = [];
        foreach ($this->groupAccess->summariesFor($user->id) as $summary) {
            if (! $summary->supervisorsPublished) {
                continue;
            }

            $role = $this->resolveSupervisorRole($summary->id, $user->id);
            if ($role !== null) {
                $rows[$summary->id] = $this->buildActualRow($summary, $role);
            }
        }
        ksort($rows);

        return array_values($rows);
    }

    private function resolveSupervisorRole(int $groupId, int $userId): ?string
    {
        try {
            $roles = $this->groupAccess->rolesIn($groupId, $userId);
        } catch (Throwable) {
            return null;
        }

        return match (true) {
            in_array(GroupRole::PrimarySupervisor, $roles, true) => 'supervisor_1',
            in_array(GroupRole::SecondarySupervisor, $roles, true) => 'supervisor_2',
            default => null,
        };
    }

    /**
     * @return list<ExaminedGroupRow>
     */
    private function resolveActualExaminedGroups(User $user): array
    {
        $candidateSummaries = [];

        foreach ($this->groupAccess->summariesFor($user->id) as $summary) {
            $candidateSummaries[$summary->id] = $summary;
        }

        if (config('modul1.contracts') === 'fake') {
            foreach (array_keys(SampleData::GROUPS) as $groupId) {
                if (! isset($candidateSummaries[$groupId])) {
                    try {
                        $candidateSummaries[$groupId] = $this->groupAccess->summary($groupId);
                    } catch (Throwable) {
                        continue;
                    }
                }
            }
        }

        ksort($candidateSummaries);
        $rows = [];

        foreach ($candidateSummaries as $groupId => $summary) {
            if (! $summary->supervisorsPublished) {
                continue;
            }

            $examinerRole = $this->resolveActiveExaminerRole($groupId, $user->id);
            if ($examinerRole === null) {
                continue;
            }

            $rows[] = $this->buildActualRow($summary, $examinerRole);
        }

        return $rows;
    }

    private function resolveActiveExaminerRole(int $groupId, int $userId): ?string
    {
        try {
            $current = $this->examiners->current($groupId);
            if ($current !== null) {
                if ($current->examiner1Id === $userId) {
                    return 'examiner_1';
                }
                if ($current->examiner2Id === $userId) {
                    return 'examiner_2';
                }

                return null;
            }
        } catch (Throwable) {
            // Fallback ke pemeriksaan peran lewat GroupAccessGate.
        }

        try {
            foreach ($this->groupAccess->rolesIn($groupId, $userId) as $role) {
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

    private function buildActualRow(GroupSummary $summary, string $roleKey): ExaminedGroupRow
    {
        $stages = $this->stageMapForGroup($summary->id);
        $defaultStageId = array_key_first($stages) ?? SampleData::STAGE_SEMPRO;
        $defaultStageName = $stages[$defaultStageId] ?? 'Seminar Proposal';

        $dbContext = $this->resolveDatabaseScheduleContext($summary->id, $stages);
        $stageId = $dbContext['stageId'] ?? ($this->submissionStore->activeStageOverride($summary->id) ?? $defaultStageId);
        $stageName = $stages[$stageId] ?? ($dbContext['stageName'] ?? $defaultStageName);

        $storeSubmission = $this->submissionStore->find($summary->id, $stageId);
        $scheduleId = $dbContext['scheduleId'] ?? null;

        if ($dbContext !== null && $dbContext['scheduleText'] !== null) {
            $scheduleText = $dbContext['scheduleText'];
            $statusLabel = $dbContext['statusLabel'];
        } elseif ($storeSubmission !== null) {
            $scheduleText = match ($storeSubmission->status) {
                SubmissionStatus::Approved => 'Menunggu jadwal Koordinator',
                SubmissionStatus::Rejected => 'Pengajuan dikembalikan untuk perbaikan',
                default => 'Menunggu persetujuan pengajuan',
            };
            $statusLabel = match ($storeSubmission->status) {
                SubmissionStatus::PendingSupervisor => 'Menunggu Pembimbing',
                SubmissionStatus::PendingBaaf => 'Menunggu BAAF',
                SubmissionStatus::PendingCoordinator => 'Menunggu Koordinator',
                SubmissionStatus::Approved => 'Siap Dijadwalkan',
                SubmissionStatus::Rejected => 'Ditolak',
            };
        } elseif ($dbContext !== null) {
            $scheduleText = match ($dbContext['statusLabel']) {
                'Siap Dijadwalkan' => 'Menunggu jadwal Koordinator',
                'Ditolak' => 'Pengajuan dikembalikan untuk perbaikan',
                default => 'Menunggu persetujuan pengajuan',
            };
            $statusLabel = $dbContext['statusLabel'];
        } else {
            $scheduleText = 'Belum dijadwalkan';
            $statusLabel = 'Siap diajukan';
        }

        // Isolasi M06: berkas sidang / Ruang Ujian hanya terbuka setelah jadwal terbit untuk penguji tersebut.
        $isSupervisor = isset(self::SUPERVISOR_ROLE_LABELS[$roleKey]);
        $roomUrl = match (true) {
            $scheduleId !== null && $scheduleId > 0 => route('m2.exam-room.show', ['schedule' => $scheduleId, 'tab' => 'berkas']),
            $isSupervisor => route('m2.exam-room.group', ['group' => $summary->id]),
            default => null,
        };

        return new ExaminedGroupRow(
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            title: $summary->currentTitle ?? 'Judul belum ditetapkan',
            memberNames: array_values(array_map(
                static fn (GroupMember $m): string => $m->name,
                $summary->members,
            )),
            roleKey: $roleKey,
            roleLabel: self::EXAMINER_ROLE_LABELS[$roleKey] ?? self::SUPERVISOR_ROLE_LABELS[$roleKey],
            scheduleText: $scheduleText,
            stageStatusText: "{$stageName} · {$statusLabel}",
            roomUrl: $roomUrl,
            isSample: false,
        );
    }

    /**
     * @param  array<int, string>  $stages
     * @return array{stageId: int, stageName: string, scheduleId: ?int, scheduleText: ?string, statusLabel: string}|null
     */
    private function resolveDatabaseScheduleContext(int $groupId, array $stages): ?array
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

            $schedule = DB::table('assessment_schedules')
                ->where('assessment_submission_id', $submission->id)
                ->orderByDesc('id')
                ->first(['id', 'exam_date', 'start_time', 'end_time', 'room_id', 'meeting_url', 'status']);

            if ($schedule === null) {
                $statusLabel = match ((string) $submission->status) {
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
                    'scheduleId' => null,
                    'scheduleText' => null,
                    'statusLabel' => $statusLabel,
                ];
            }

            $scheduleId = (int) $schedule->id;
            $isClosed = DB::table('assessment_results')->where('assessment_schedule_id', $scheduleId)->exists();
            $scheduleStatus = (string) $schedule->status;

            $statusLabel = match (true) {
                $isClosed || (string) $submission->status === 'completed' => 'Selesai',
                $scheduleStatus === 'published' => 'Terjadwal',
                default => 'Menunggu publikasi jadwal',
            };

            return [
                'stageId' => $stageId,
                'stageName' => $stageName,
                'scheduleId' => $scheduleStatus === 'published' ? $scheduleId : null,
                'scheduleText' => $this->formatScheduleText(
                    examDate: (string) $schedule->exam_date,
                    startTime: (string) $schedule->start_time,
                    endTime: $schedule->end_time !== null ? (string) $schedule->end_time : null,
                    roomId: $schedule->room_id !== null ? (int) $schedule->room_id : null,
                    meetingUrl: $schedule->meeting_url !== null ? (string) $schedule->meeting_url : null,
                    scheduleStatus: $scheduleStatus,
                ),
                'statusLabel' => $statusLabel,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function formatScheduleText(
        string $examDate,
        string $startTime,
        ?string $endTime,
        ?int $roomId,
        ?string $meetingUrl,
        string $scheduleStatus,
    ): string {
        $dateLabel = CarbonImmutable::parse($examDate, 'Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('l, j M Y');

        $startHm = substr($startTime, 0, 5);
        $endHm = $endTime !== null && $endTime !== '' ? substr($endTime, 0, 5) : null;
        $startDot = str_replace(':', '.', $startHm);
        $endDot = $endHm !== null ? str_replace(':', '.', $endHm) : null;
        $timeLabel = $endDot !== null ? "{$startDot}–{$endDot} WIB" : "{$startDot} WIB";

        if ($scheduleStatus === 'drafted') {
            return "{$dateLabel} · {$timeLabel} · ruang menunggu BAAF";
        }

        $venueLabel = null;
        if ($roomId !== null) {
            try {
                $venueLabel = $this->rooms->find($roomId)?->name;
            } catch (Throwable) {
                $venueLabel = null;
            }
        }

        if ($venueLabel === null || $venueLabel === '') {
            $venueLabel = ($meetingUrl !== null && $meetingUrl !== '') ? 'Daring (Zoom/Meet)' : 'Menunggu ruangan';
        }

        return "{$dateLabel} · {$timeLabel} · {$venueLabel}";
    }

    /**
     * @return array<int, string>
     */
    private function stageMapForGroup(int $groupId): array
    {
        try {
            $snapshot = $this->configurations->snapshotForGroup($groupId);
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
            // Fallback ke tahap bawaan SampleData.
        }

        return [
            SampleData::STAGE_SEMPRO => 'Seminar Proposal',
            SampleData::STAGE_SIDANG => 'Sidang TA-II',
        ];
    }

    /**
     * @param  list<ExaminedGroupRow>  $actualRows
     * @return list<ExaminedGroupRow>
     */
    private function buildSimulatedTerisiRows(User $user, array $actualRows): array
    {
        if ($actualRows !== []) {
            $first = $actualRows[0];
            $upgradedFirst = new ExaminedGroupRow(
                groupId: $first->groupId,
                groupCode: $first->groupCode,
                title: $first->title,
                memberNames: $first->memberNames,
                roleKey: $first->roleKey,
                roleLabel: $first->roleLabel,
                scheduleText: 'Selasa, 12 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD 511',
                stageStatusText: 'Seminar Proposal · Terjadwal',
                roomUrl: route('m2.exam-room.group', ['group' => $first->groupId, 'tab' => 'berkas', 'simulasi' => 'berkas']),
                isSample: false,
            );

            return [$upgradedFirst, ...array_slice($actualRows, 1)];
        }

        // Bila akun dosen yang login belum memiliki kelompok penguji nyata, gunakan kelompok pertamanya untuk pratinjau alur Buka ruang.
        $fallbackSummary = $this->groupAccess->summariesFor($user->id)[0] ?? null;
        if ($fallbackSummary !== null) {
            return [
                new ExaminedGroupRow(
                    groupId: $fallbackSummary->id,
                    groupCode: $fallbackSummary->officialCode,
                    title: $fallbackSummary->currentTitle ?? 'Sistem Monitoring Kualitas Air',
                    memberNames: array_values(array_map(
                        static fn (GroupMember $m): string => $m->name,
                        $fallbackSummary->members,
                    )),
                    roleKey: 'examiner_1',
                    roleLabel: self::EXAMINER_ROLE_LABELS['examiner_1'],
                    scheduleText: 'Selasa, 12 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD 511',
                    stageStatusText: 'Seminar Proposal · Terjadwal',
                    roomUrl: route('m2.exam-room.group', ['group' => $fallbackSummary->id, 'tab' => 'berkas', 'simulasi' => 'berkas']),
                    isSample: false,
                ),
            ];
        }

        return [];
    }

    private function sampleTaif7Row(): ExaminedGroupRow
    {
        return new ExaminedGroupRow(
            groupId: 0,
            groupCode: 'TAIF-7',
            title: 'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
            memberNames: ['Andreas Simbolon', 'Maria Hutabarat'],
            roleKey: 'examiner_1',
            roleLabel: self::EXAMINER_ROLE_LABELS['examiner_1'],
            scheduleText: 'Selasa, 12 Jan 2027 · Sesi 1 (08.00–10.00 WIB) · GD421',
            stageStatusText: 'Seminar Proposal · Terjadwal',
            roomUrl: null,
            isSample: true,
        );
    }

    /**
     * Preset simulasi ?simulasi=penguji2 sesuai screenshot "Mahasiswa sedang mengajukan.png".
     *
     * @return list<ExaminedGroupRow>
     */
    private function samplePenguji2Rows(): array
    {
        return [
            new ExaminedGroupRow(
                groupId: 0,
                groupCode: 'TAIF-7',
                title: 'Klasifikasi Berita Hoaks Berbahasa Batak Toba',
                memberNames: ['Andreas Simbolon', 'Maria Hutabarat'],
                roleKey: 'examiner_2',
                roleLabel: self::EXAMINER_ROLE_LABELS['examiner_2'],
                scheduleText: 'Selasa, 12 Jan 2027 · 08.00–10.00 WIB · GD421',
                stageStatusText: 'Seminar Proposal · Terjadwal',
                roomUrl: null,
                isSample: true,
            ),
            new ExaminedGroupRow(
                groupId: 0,
                groupCode: 'TAIF-8',
                title: 'Prediksi Hasil Panen Padi Berbasis Data Cuaca',
                memberNames: ['Kevin Situmorang', 'Ruth Gultom'],
                roleKey: 'examiner_2',
                roleLabel: self::EXAMINER_ROLE_LABELS['examiner_2'],
                scheduleText: 'Senin, 11 Jan 2027 · 10.00–12.00 WIB · GD422',
                stageStatusText: 'Seminar Proposal · Terjadwal',
                roomUrl: null,
                isSample: true,
            ),
        ];
    }
}
