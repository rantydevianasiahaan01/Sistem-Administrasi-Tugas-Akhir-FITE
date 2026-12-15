<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\ApprovalStep as ContractApprovalStep;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Configuration\GroupConfigSnapshot;
use App\Contracts\Modul1\Configuration\StageConfig;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SubmissionStatus as DocumentSubmissionStatus;
use App\Contracts\Modul1\Documents\SubmittedDocument;
use App\Contracts\Modul1\Fakes\FakeConfigurationReader;
use App\Contracts\Modul1\Fakes\FakeDocumentReader;
use App\Contracts\Modul1\Fakes\FakeFileAccessService;
use App\Contracts\Modul1\Fakes\FakeGroupAccessGate;
use App\Contracts\Modul1\Fakes\FakePeriodReader;
use App\Contracts\Modul1\Fakes\FakeTimelineWindowService;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileMetadata;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupLecturer;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Contracts\Modul1\Timeline\ActivityWindow;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\GateCheckResult;
use App\Modules\Modul2\Features\Submissions\Data\StageDocumentRow;
use App\Modules\Modul2\Features\Submissions\Data\StageViewItem;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionFileRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Data\SupervisorDecisionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SupervisorQueueItem;
use App\Modules\Modul2\Features\Submissions\Data\SupervisorReviewFileRow;
use App\Shared\Navigation\Menu;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Orkestrasi F06.1 (Pengajuan seminar/sidang sesuai tahap aktif) & F06.2 (Gate kelayakan).
 * Hanya menggunakan kontrak publik App\Contracts\Modul1 dan komponen internal Submissions.
 */
final class SubmissionService
{
    private const VIRTUAL_STAGE_TA1_DEFENSE = 101;

    private const VIRTUAL_STAGE_TA2_SEMINAR = 102;

    public function __construct(
        private readonly GroupAccessGate $groupAccess,
        private readonly ConfigurationReader $configurations,
        private readonly DocumentReader $documents,
        private readonly TimelineWindowService $timeline,
        private readonly FileStorageService $fileStorage,
        private readonly FileAccessService $fileAccess,
        private readonly NotificationService $notifications,
        private readonly PeriodReader $periods,
        private readonly ProgressReader $progress,
        private readonly EligibilityGateService $gateService,
        private readonly SubmissionWorkflow $workflow,
        private readonly SubmissionStore $store,
    ) {}

    /**
     * Menentukan kelompok TA milik mahasiswa yang sedang login.
     */
    public function resolveStudentGroup(User $user): ?GroupSummary
    {
        $userId = (int) $user->id;

        foreach ($this->groupAccess->summariesFor($userId) as $summary) {
            if ($this->groupAccess->isMember($summary->id, $userId)) {
                return $summary;
            }
        }

        $studentProgress = $this->progress->forStudent($userId);
        if ($studentProgress !== null) {
            try {
                return $this->groupAccess->summary($studentProgress->groupId);
            } catch (ResourceNotFoundException) {
                return (new FakeGroupAccessGate)->summary($studentProgress->groupId);
            }
        }

        // Fallback pratinjau lokal bila login memakai akun demo '11322001' dari DemoUserSeeder
        if ($this->isLocalDemoStudent($user)) {
            return $this->summaryWithLocalFallback(1);
        }

        return null;
    }

    /**
     * Memuat ringkasan kelompok beserta pemeriksaan hak akses pengguna (Anggota, Pembimbing, atau Koordinator prodi).
     *
     * @return array{summary: GroupSummary, canSubmit: bool, viewerRole: string, actorId: int}
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function authorizeGroupContext(int $groupId, User $user): array
    {
        $summary = $this->summaryForGroup($groupId, $user);
        $actorId = $this->effectiveActorId($user, $groupId);
        $gate = $this->gateForGroup($groupId, $user);

        if ($gate->isMember($groupId, $actorId)) {
            return [
                'summary' => $summary,
                'canSubmit' => true,
                'viewerRole' => 'mahasiswa',
                'actorId' => $actorId,
            ];
        }

        if ($gate->isPrimarySupervisor($groupId, $actorId) || $gate->isSecondarySupervisor($groupId, $actorId)) {
            return [
                'summary' => $summary,
                'canSubmit' => false,
                'viewerRole' => 'pembimbing',
                'actorId' => $actorId,
            ];
        }

        if ($gate->isCoordinatorOf($groupId, $actorId) || $user->isCoordinatorOf($summary->studyProgramId)) {
            return [
                'summary' => $summary,
                'canSubmit' => false,
                'viewerRole' => 'koordinator',
                'actorId' => $actorId,
            ];
        }

        throw NotAuthorizedException::for('membuka pengajuan seminar/sidang kelompok ini');
    }

    public function periodForGroup(GroupSummary $group): ?PeriodData
    {
        $period = $this->periods->find($group->periodId);
        if ($period !== null) {
            return $period;
        }

        if (app()->environment('local')) {
            return (new FakePeriodReader)->find($group->periodId);
        }

        return null;
    }

    /**
     * Menyusun daftar tahapan asesmen untuk kelompok beserta status aktif/terkunci/selesai (AC-F06.1-01).
     *
     * @return list<StageViewItem>
     */
    public function stagesForGroup(GroupSummary $group): array
    {
        $snapshot = $this->snapshotForGroup($group->id);
        $activeStageId = $this->activeStageIdForGroup($group, $snapshot);

        // Bila snapshot memakai 2 tahap contoh SampleData (Sempro & Sidang TA-II),
        // tampilkan ke-4 kegiatan asesmen FITE sesuai prototipe PageMhsAjuan & AC-F06.1-01.
        if ($this->isTwoStageSampleSnapshot($snapshot)) {
            $semproChain = $this->mapApprovalChain($snapshot->stages[0]->approvalSteps);
            $sidangChain = $this->mapApprovalChain($snapshot->stages[1]->approvalSteps);

            $raw = [
                ['id' => SampleData::STAGE_SEMPRO, 'name' => 'Seminar Proposal', 'order' => 1, 'phase' => 'ta_1', 'backed' => true, 'chain' => $semproChain],
                ['id' => self::VIRTUAL_STAGE_TA1_DEFENSE, 'name' => 'Sidang TA-I', 'order' => 2, 'phase' => 'ta_1', 'backed' => false, 'chain' => $semproChain],
                ['id' => self::VIRTUAL_STAGE_TA2_SEMINAR, 'name' => 'Seminar Hasil', 'order' => 3, 'phase' => 'ta_2', 'backed' => false, 'chain' => $sidangChain],
                ['id' => SampleData::STAGE_SIDANG, 'name' => 'Sidang TA-II', 'order' => 4, 'phase' => 'ta_2', 'backed' => true, 'chain' => $sidangChain],
            ];

            $activeOrder = 1;
            foreach ($raw as $item) {
                if ($item['id'] === $activeStageId) {
                    $activeOrder = $item['order'];
                    break;
                }
            }

            $states = $this->stageStates(
                array_map(static fn (array $s): array => ['id' => $s['id'], 'order' => $s['order'], 'name' => $s['name']], $raw),
                $activeOrder,
                $this->completedStageIds($group->id),
            );

            return array_map(
                fn (array $s): StageViewItem => new StageViewItem(
                    id: $s['id'],
                    name: $s['name'],
                    order: $s['order'],
                    phaseCode: $s['phase'],
                    phaseLabel: $this->formatPhaseLabel($s['phase']),
                    state: $states[$s['id']],
                    isBackedByContract: $s['backed'],
                    approvalChain: $s['chain'],
                ),
                $raw,
            );
        }

        $stages = array_values(array_filter(
            $snapshot->stages,
            static fn (StageConfig $s): bool => $s->isActive,
        ));
        usort($stages, static fn (StageConfig $a, StageConfig $b): int => $a->order <=> $b->order);

        $activeOrder = $stages[0]->order ?? 1;
        foreach ($stages as $stage) {
            if ($stage->id === $activeStageId) {
                $activeOrder = $stage->order;
                break;
            }
        }

        $states = $this->stageStates(
            array_map(static fn (StageConfig $s): array => ['id' => $s->id, 'order' => $s->order, 'name' => $s->name], $stages),
            $activeOrder,
            $this->completedStageIds($group->id),
        );

        return array_map(
            fn (StageConfig $s): StageViewItem => new StageViewItem(
                id: $s->id,
                name: $s->name,
                order: $s->order,
                phaseCode: $s->phase,
                phaseLabel: $this->formatPhaseLabel($s->phase),
                state: $states[$s->id],
                isBackedByContract: true,
                approvalChain: $this->mapApprovalChain($s->approvalSteps),
            ),
            $stages,
        );
    }

    public function activeStageForGroup(GroupSummary $group): StageViewItem
    {
        $stages = $this->stagesForGroup($group);
        $lastCompleted = null;
        foreach ($stages as $stage) {
            if ($stage->isActive()) {
                return $stage;
            }
            if ($stage->isCompleted()) {
                $lastCompleted = $stage;
            }
        }

        // Seluruh tahap asesmen selesai: tahap terakhir yang selesai menjadi acuan, bukan tahap pertama.
        return $lastCompleted ?? $stages[0];
    }

    /**
     * DEF-BB-003: status tiap tahap memperhitungkan pengajuan yang sudah `completed` di database. Tahap selesai
     * tampil Selesai walau urutan tahap aktif tertinggal, dan tahap aktif maju melewati tahap yang sudah selesai.
     * Tahap "Artefak Akhir" bukan kegiatan asesmen sehingga tidak pernah menjadi tahap aktif hasil pemajuan ini.
     *
     * @param  list<array{id: int, order: int, name: string}>  $stages  urut order
     * @param  array<int, true>  $completed
     * @return array<int, string> id tahap → completed|active|locked
     */
    private function stageStates(array $stages, int $activeOrder, array $completed): array
    {
        $isArtifactStage = static fn (array $s): bool => mb_strtolower(trim($s['name'])) === 'artefak akhir';

        foreach ($stages as $stage) {
            if ($stage['order'] === $activeOrder && isset($completed[$stage['id']])) {
                $next = null;
                foreach ($stages as $candidate) {
                    if ($candidate['order'] > $activeOrder && ! $isArtifactStage($candidate)) {
                        $next = $candidate;
                        break;
                    }
                }
                $activeOrder = $next['order'] ?? PHP_INT_MAX;
            }
        }

        $states = [];
        foreach ($stages as $stage) {
            $states[$stage['id']] = match (true) {
                isset($completed[$stage['id']]), $stage['order'] < $activeOrder => 'completed',
                $stage['order'] === $activeOrder => 'active',
                default => 'locked',
            };
        }

        return $states;
    }

    /**
     * Tahap yang sudah tuntas menurut pengajuan terakhirnya: hasil Lulus Tanpa Perbaikan, atau Lulus Dengan
     * Perbaikan yang revisinya sudah disetujui seluruh dosen (status pengajuan boleh masih `scheduled`); atau
     * pengajuan `completed` tanpa hasil tercatat. Revisi yang masih berjalan atau Tidak Lulus tetap menahan tahap.
     *
     * @return array<int, true>
     */
    private function completedStageIds(int $groupId): array
    {
        if (config('modul1.contracts') === 'fake') {
            return [];
        }

        try {
            $latest = DB::table('assessment_submissions')->where('ta_group_id', $groupId)->orderBy('id')
                ->get(['id', 'stage_id', 'status'])->keyBy('stage_id');
            $completed = [];

            foreach ($latest as $row) {
                $result = DB::table('assessment_results as ar')
                    ->join('assessment_schedules as sc', 'sc.id', '=', 'ar.assessment_schedule_id')
                    ->where('sc.assessment_submission_id', $row->id)
                    ->orderByDesc('ar.id')
                    ->first(['ar.id', 'ar.outcome']);

                $cleared = $result === null
                    ? (string) $row->status === 'completed'
                    : match ((string) $result->outcome) {
                        'passed_without_revision' => true,
                        'passed_with_revision' => DB::table('revisions')
                            ->where('assessment_result_id', $result->id)->where('status', 'completed')->exists(),
                        default => false,
                    };

                if ($cleared) {
                    $completed[(int) $row->stage_id] = true;
                }
            }

            return $completed;
        } catch (Throwable) {
            return [];
        }
    }

    public function findSubmission(int $groupId, int $stageId): ?AssessmentSubmissionRecord
    {
        return $this->store->find($groupId, $stageId);
    }

    public function evaluateGate(int $groupId, int $stageId, ?string $simulationScenario = null): GateCheckResult
    {
        $existing = $this->store->find($groupId, $stageId);
        $cycle = $existing !== null
            ? ($existing->status === SubmissionStatus::Rejected ? $existing->cycle + 1 : $existing->cycle)
            : 1;

        $scenario = $simulationScenario !== null && $simulationScenario !== ''
            ? $simulationScenario
            : $this->requestSimulationScenario();

        return $this->gateService->evaluate($groupId, $stageId, $cycle, $scenario);
    }

    /**
     * @return list<SubmittedDocument>
     */
    public function stageDocuments(int $groupId, int $stageId): array
    {
        try {
            $docs = $this->documents->forStage($groupId, $stageId);
            if ($docs !== [] || ! app()->environment('local')) {
                return $docs;
            }
        } catch (Throwable) {
            if (! app()->environment('local')) {
                return [];
            }
        }

        return (new FakeDocumentReader)->forStage($groupId, $stageId);
    }

    /**
     * Daftar baris berkas pada kartu "Berkas yang ikut diajukan" (F06.1 — PageMhsAjuan),
     * mengambil dokumen tahap & bukti similarity dari Modul 1 beserta metadata ukuran file.
     *
     * @return list<StageDocumentRow>
     */
    public function documentRows(GroupSummary $group, int $stageId, int $actorId): array
    {
        $memberUsersById = [];
        foreach ($group->members as $member) {
            $memberUsersById[$member->studentId] = [
                'name' => $member->name,
                'username' => strtoupper($member->username),
            ];
        }

        $rows = [];
        foreach ($this->stageDocuments($group->id, $stageId) as $doc) {
            $meta = $doc->fileId !== null ? $this->safeFileMetadata($doc->fileId, $actorId) : null;
            $owner = $doc->studentId !== null ? ($memberUsersById[$doc->studentId] ?? null) : null;
            $docLabel = $owner !== null ? "{$doc->name} ({$owner['name']})" : $doc->name;

            $slug = str_replace(' ', '_', $doc->name);
            $suffix = $owner !== null ? "_{$owner['username']}" : '_v1';
            $fallbackName = "{$slug}_{$group->officialCode}{$suffix}.pdf";
            $fileName = $this->resolveDisplayFileName($meta, $fallbackName, $doc->fileId !== null);

            $rows[] = new StageDocumentRow(
                key: "doc-{$doc->id}",
                documentName: $docLabel,
                fileName: $fileName,
                sizeLabel: $doc->fileId !== null
                    ? $this->formatFileSize($meta?->size ?? 1024)
                    : 'Belum diunggah di Modul 1',
                sizeBytes: $meta?->size ?? 0,
                fileId: $doc->fileId,
                checksumSha256: $meta?->checksumSha256,
                status: $doc->status,
            );

            if ($doc->similarity !== null && $doc->fileId !== null) {
                if ($doc->similarity->turnitinProofFileId !== null) {
                    $tMeta = $this->safeFileMetadata($doc->similarity->turnitinProofFileId, $actorId);
                    $rows[] = new StageDocumentRow(
                        key: "turnitin-{$doc->id}",
                        documentName: "Laporan Similarity Turnitin ({$doc->name})",
                        fileName: $this->resolveDisplayFileName($tMeta, "Turnitin_{$slug}_{$group->officialCode}_v1.pdf", true),
                        sizeLabel: $this->formatFileSize($tMeta?->size ?? 1024),
                        sizeBytes: $tMeta?->size ?? 1024,
                        fileId: $doc->similarity->turnitinProofFileId,
                        checksumSha256: $tMeta?->checksumSha256,
                        status: $doc->similarity->validation === 'pass'
                            ? DocumentSubmissionStatus::Approved
                            : DocumentSubmissionStatus::PendingReview,
                    );
                }

                if ($doc->similarity->genaiProofFileId !== null) {
                    $gMeta = $this->safeFileMetadata($doc->similarity->genaiProofFileId, $actorId);
                    $rows[] = new StageDocumentRow(
                        key: "genai-{$doc->id}",
                        documentName: "Hasil Deteksi GenAI ({$doc->name})",
                        fileName: $this->resolveDisplayFileName($gMeta, "GenAI_{$slug}_{$group->officialCode}_v1.pdf", true),
                        sizeLabel: $this->formatFileSize($gMeta?->size ?? 1024),
                        sizeBytes: $gMeta?->size ?? 1024,
                        fileId: $doc->similarity->genaiProofFileId,
                        checksumSha256: $gMeta?->checksumSha256,
                        status: $doc->similarity->validation === 'pass'
                            ? DocumentSubmissionStatus::Approved
                            : DocumentSubmissionStatus::PendingReview,
                    );
                }
            }
        }

        return $rows;
    }

    /**
     * Nama Penguji 1 & Penguji 2 yang sudah ditetapkan Koordinator TA (null bila belum).
     *
     * @return array{0: ?string, 1: ?string}
     */
    public function examinerPairForBanner(GroupSummary $group): array
    {
        return [
            $this->lecturerNameByRole($group, GroupRole::Examiner1),
            $this->lecturerNameByRole($group, GroupRole::Examiner2),
        ];
    }

    public function stageWindow(int $groupId, int $stageId): ?ActivityWindow
    {
        try {
            return $this->timeline->windowForStage($groupId, $stageId);
        } catch (Throwable) {
            if (app()->environment('local') && SampleData::group($groupId) !== null) {
                try {
                    return (new FakeTimelineWindowService)->windowForStage($groupId, $stageId);
                } catch (Throwable) {
                    return null;
                }
            }

            return null;
        }
    }

    /**
     * Gabungan riwayat pengajuan dan percobaan gate yang gagal pada tahap tersebut (terbaru di atas).
     *
     * @return list<SubmissionHistoryEntry>
     */
    public function historyForStage(int $groupId, int $stageId): array
    {
        $submission = $this->store->find($groupId, $stageId);
        $entries = [
            ...($submission?->history ?? []),
            ...$this->store->gateAttemptLogs($groupId, $stageId),
        ];

        usort(
            $entries,
            static fn (SubmissionHistoryEntry $a, SubmissionHistoryEntry $b): int => $b->occurredAt <=> $a->occurredAt,
        );

        return $entries;
    }

    /**
     * Mengirim pengajuan baru atau pengajuan ulang seminar/sidang untuk tahap aktif (F06.1, F06.2, F06.5).
     *
     * @throws NotAuthorizedException
     * @throws ValidationException
     * @throws RuleViolationException
     */
    public function submit(
        int $groupId,
        int $stageId,
        User $user,
        ?UploadedFile $uploadedFile,
        ?string $note = null,
        ?string $fileLabel = null,
        ?string $simulationScenario = null,
    ): AssessmentSubmissionRecord {
        $context = $this->authorizeGroupContext($groupId, $user);
        if (! $context['canSubmit']) {
            throw NotAuthorizedException::for('mengajukan seminar/sidang untuk kelompok ini');
        }

        $summary = $context['summary'];
        $actorId = $context['actorId'];
        $actorName = trim((string) $user->name) !== '' ? (string) $user->name : SampleData::userName($actorId);

        // 1. Pastikan hanya tahap aktif kelompok yang dapat diajukan (AC-F06.1-01).
        $stages = $this->stagesForGroup($summary);
        $targetStage = null;
        foreach ($stages as $stage) {
            if ($stage->id === $stageId) {
                $targetStage = $stage;
                break;
            }
        }

        if ($targetStage === null || ! $targetStage->isActive() || ! $targetStage->isBackedByContract) {
            throw RuleViolationException::because([
                new Reason('stage_not_active', 'Hanya kegiatan pada tahap aktif kelompok yang dapat diajukan.'),
            ]);
        }

        // 2. Tolak pengajuan ganda bila sudah ada pengajuan aktif (AC-F06.1-03, BR-02).
        $existing = $this->store->find($groupId, $stageId);
        if ($existing !== null && $existing->isActiveInProgress()) {
            throw RuleViolationException::because([
                new Reason(
                    'duplicate_active_submission',
                    "Pengajuan {$targetStage->name} sedang diproses ({$existing->status->label()}) dan tidak dapat dikirim ganda.",
                ),
            ]);
        }

        // 3. Validasi berkas tambahan bila mahasiswa mengunggah PDF baru (AC-F06.1-02, AC-F06.1-04).
        if ($uploadedFile !== null) {
            if (! $uploadedFile->isValid()) {
                throw RuleViolationException::because([
                    new Reason('file_upload_failed', 'Unggah berkas pengajuan gagal. Pengajuan tidak disimpan, silakan pilih ulang berkas Anda.'),
                ]);
            }

            $this->fileStorage->validate($uploadedFile, FileRule::pdfOnly(10));
        }

        $stageDocRows = array_values(array_filter(
            $this->documentRows($summary, $stageId, $actorId),
            static fn (StageDocumentRow $r): bool => $r->isUploaded(),
        ));

        if ($uploadedFile === null && $stageDocRows === []) {
            throw ValidationException::withMessages([
                'file' => 'Berkas pengajuan belum tersedia. Lengkapi berkas wajib tahap pada Modul 1 terlebih dahulu.',
            ]);
        }

        // 4. Jalankan pemeriksaan gate otomatis kelayakan (F06.2: AC-F06.2-01, AC-F06.2-02, AC-F06.2-03).
        $isResubmit = $existing !== null && $existing->status === SubmissionStatus::Rejected;
        $cycle = $isResubmit ? $existing->cycle + 1 : 1;
        $scenario = $simulationScenario !== null && $simulationScenario !== ''
            ? $simulationScenario
            : $this->requestSimulationScenario();
        $gateResult = $this->gateService->evaluate($groupId, $stageId, $cycle, $scenario);

        if (! $gateResult->serviceAvailable) {
            throw RuleViolationException::because([
                new Reason(
                    'readiness_service_unavailable',
                    $gateResult->errorMessage ?? EligibilityGateService::SERVICE_ERROR_MESSAGE,
                ),
            ]);
        }

        if (! $gateResult->passed) {
            $missingText = implode(' ', array_map(static fn (Reason $r): string => $r->message, $gateResult->missingRequirements));
            $this->store->appendGateAttemptLog(
                $groupId,
                $stageId,
                new SubmissionHistoryEntry(
                    cycle: $cycle,
                    actorName: 'Sistem (Gate Otomatis)',
                    stepLabel: 'Gate Kelayakan',
                    action: 'Ditolak Gate Otomatis',
                    tone: 'danger',
                    occurredAt: new DateTimeImmutable,
                    note: $missingText !== '' ? $missingText : 'Syarat kesiapan maju belum terpenuhi.',
                ),
            );

            throw RuleViolationException::because(
                $gateResult->missingRequirements !== []
                    ? $gateResult->missingRequirements
                    : [new Reason('gate_not_passed', 'Pengajuan belum memenuhi syarat kelayakan otomatis.')],
                'Pengajuan ditolak oleh Gate Otomatis karena syarat kelayakan belum terpenuhi.',
            );
        }

        $now = new DateTimeImmutable;
        $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;
        $cleanLabel = $fileLabel !== null && trim($fileLabel) !== ''
            ? trim($fileLabel)
            : "Berkas Pengajuan {$targetStage->name}";

        $chain = $targetStage->approvalChain !== []
            ? $targetStage->approvalChain
            : [ApprovalStep::Supervisor, ApprovalStep::Coordinator];

        // 5. Simpan berkas baru bila diunggah, atau lampirkan berkas tahap dari Modul 1 (AC-F06.1-04).
        $cycleFiles = [];
        $historyFileSummary = 'Berkas siap untuk diajukan.';

        if ($uploadedFile !== null) {
            try {
                $fileMeta = $this->fileStorage->store(
                    $uploadedFile,
                    new FileStoreRequest(
                        uploadedBy: $actorId,
                        kind: 'pengajuan_sidang',
                        rule: FileRule::pdfOnly(10),
                        groupId: $groupId,
                        stageId: $stageId,
                    ),
                );
            } catch (ValidationException $e) {
                throw $e;
            } catch (Throwable) {
                throw RuleViolationException::because([
                    new Reason('file_upload_failed', 'Gagal menyimpan berkas pengajuan ke penyimpanan. Pengajuan tidak disimpan, silakan coba kembali.'),
                ]);
            }

            $cycleFiles[] = new SubmissionFileRecord(
                id: $fileMeta->id,
                cycle: $cycle,
                fileId: $fileMeta->id,
                label: $cleanLabel,
                originalName: $fileMeta->originalName,
                storedName: $fileMeta->storedName,
                sizeBytes: $fileMeta->size,
                checksumSha256: $fileMeta->checksumSha256,
                uploadedBy: $actorId,
                uploadedByName: $actorName,
                uploadedAt: $fileMeta->uploadedAt,
            );
            $historyFileSummary = $isResubmit
                ? "Berkas diperbarui ({$fileMeta->originalName})."
                : "Berkas diunggah: {$fileMeta->originalName}.";
        } else {
            foreach ($stageDocRows as $row) {
                if ($row->fileId === null) {
                    continue;
                }
                $cycleFiles[] = new SubmissionFileRecord(
                    id: $row->fileId,
                    cycle: $cycle,
                    fileId: $row->fileId,
                    label: $row->documentName,
                    originalName: $row->fileName,
                    storedName: $row->fileName,
                    sizeBytes: max(1024, $row->sizeBytes),
                    checksumSha256: $row->checksumSha256 ?? hash('sha256', $row->fileName),
                    uploadedBy: $actorId,
                    uploadedByName: $actorName,
                    uploadedAt: $now,
                );
            }
        }

        // 6. Transisi status & pencatatan riwayat (baru vs ajukan ulang via SubmissionWorkflow).
        if ($isResubmit && $existing !== null) {
            $transition = $this->workflow->resubmit($existing->status, $chain, $cleanNote, $existing->rejectedStep);
            $nextStatus = $transition->to;

            $newHistory = [
                ...$existing->history,
                new SubmissionHistoryEntry(
                    cycle: $cycle,
                    actorName: $actorName,
                    stepLabel: 'Mahasiswa',
                    action: "Mengajukan ulang {$targetStage->name}",
                    tone: 'info',
                    occurredAt: $now,
                    note: $cleanNote ?? $historyFileSummary,
                ),
                new SubmissionHistoryEntry(
                    cycle: $cycle,
                    actorName: 'Sistem (Gate Otomatis)',
                    stepLabel: 'Gate Kelayakan',
                    action: 'Lolos Gate Otomatis (pengajuan ulang) · Diteruskan ke '.match ($transition->step) {
                        ApprovalStep::Supervisor => 'Dosen Pembimbing',
                        ApprovalStep::Baaf => 'BAAF',
                        ApprovalStep::Coordinator => 'Koordinator TA',
                    },
                    tone: 'success',
                    occurredAt: $now,
                    note: 'Dokumen lengkap, similarity lolos, dan bimbingan cukup.',
                ),
            ];

            $record = new AssessmentSubmissionRecord(
                id: $existing->id,
                groupId: $groupId,
                stageId: $stageId,
                attemptNo: $existing->attemptNo,
                cycle: $cycle,
                status: $nextStatus,
                approvalChain: $chain,
                submittedBy: $actorId,
                submittedByName: $actorName,
                submittedAt: $now,
                note: $cleanNote,
                rejectedBy: null,
                rejectedStep: null,
                rejectedAt: null,
                rejectionNote: null,
                files: [...$existing->files, ...$cycleFiles],
                gateChecks: [...$existing->gateChecks, $gateResult],
                history: $newHistory,
            );
        } else {
            $firstStep = $chain[0];
            $nextStatus = $firstStep->pendingStatus();

            $record = new AssessmentSubmissionRecord(
                id: $this->store->nextSubmissionId(),
                groupId: $groupId,
                stageId: $stageId,
                attemptNo: 1,
                cycle: 1,
                status: $nextStatus,
                approvalChain: $chain,
                submittedBy: $actorId,
                submittedByName: $actorName,
                submittedAt: $now,
                note: $cleanNote,
                files: $cycleFiles,
                gateChecks: [$gateResult],
                history: [
                    new SubmissionHistoryEntry(
                        cycle: 1,
                        actorName: $actorName,
                        stepLabel: 'Mahasiswa',
                        action: "Mengirim pengajuan {$targetStage->name}",
                        tone: 'info',
                        occurredAt: $now,
                        note: $cleanNote ?? $historyFileSummary,
                    ),
                    new SubmissionHistoryEntry(
                        cycle: 1,
                        actorName: 'Sistem (Gate Otomatis)',
                        stepLabel: 'Gate Kelayakan',
                        action: 'Lolos Gate Otomatis · Masuk antrean Dosen Pembimbing',
                        tone: 'success',
                        occurredAt: $now,
                        note: 'Dokumen lengkap, similarity lolos, dan bimbingan cukup.',
                    ),
                ],
            );
        }

        $this->store->save($record);
        $this->notifySupervisors($summary, $targetStage, $record, $isResubmit);

        return $record;
    }

    /**
     * Penolakan pengajuan dengan catatan wajib memakai SubmissionWorkflow (F06.5 / F06.6).
     *
     * @throws ValidationException
     * @throws RuleViolationException
     */
    public function reject(int $groupId, int $stageId, string $actorName, ?string $note): AssessmentSubmissionRecord
    {
        $existing = $this->store->find($groupId, $stageId);
        if ($existing === null) {
            throw RuleViolationException::because([
                new Reason('submission_not_found', 'Belum ada pengajuan aktif untuk ditolak.'),
            ]);
        }

        $transition = $this->workflow->reject($existing->status, $note);
        $now = new DateTimeImmutable;
        $stepLabel = match ($transition->step) {
            ApprovalStep::Supervisor => 'Dosen Pembimbing',
            ApprovalStep::Coordinator => 'Koordinator TA',
            ApprovalStep::Baaf => 'BAAF',
            null => 'Penyetuju',
        };

        $updated = new AssessmentSubmissionRecord(
            id: $existing->id,
            groupId: $existing->groupId,
            stageId: $existing->stageId,
            attemptNo: $existing->attemptNo,
            cycle: $existing->cycle,
            status: $transition->to,
            approvalChain: $existing->approvalChain,
            submittedBy: $existing->submittedBy,
            submittedByName: $existing->submittedByName,
            submittedAt: $existing->submittedAt,
            note: $existing->note,
            rejectedBy: $actorName,
            rejectedStep: $transition->step,
            rejectedAt: $now,
            rejectionNote: $transition->note,
            files: $existing->files,
            gateChecks: $existing->gateChecks,
            history: [
                ...$existing->history,
                new SubmissionHistoryEntry(
                    cycle: $existing->cycle,
                    actorName: $actorName,
                    stepLabel: $stepLabel,
                    action: 'Pengajuan ditolak dengan catatan',
                    tone: 'danger',
                    occurredAt: $now,
                    note: $transition->note,
                ),
            ],
        );

        return $this->store->save($updated);
    }

    /**
     * Helper mencari nama dosen berdasarkan peran di kelompok.
     */
    public function lecturerNameByRole(GroupSummary $group, GroupRole $role): ?string
    {
        foreach ($group->lecturers as $lecturer) {
            if ($lecturer instanceof GroupLecturer && $lecturer->role === $role) {
                return $lecturer->name;
            }
        }

        return null;
    }

    /**
     * Memastikan pengguna yang login adalah Dosen dan mengembalikan ID dosen efektif (F06.3, F06.6).
     *
     * @throws NotAuthorizedException
     */
    public function authorizeLecturer(User $user): int
    {
        $type = $user->account_type;
        if (is_string($type)) {
            $type = AccountType::tryFrom($type);
        }

        if ($type !== AccountType::Lecturer) {
            throw NotAuthorizedException::for('membuka halaman persetujuan pembimbing');
        }

        return $this->effectiveLecturerId($user);
    }

    /**
     * Daftar kelompok yang dibimbing pengguna sebagai Pembimbing 1 (PrimarySupervisor).
     *
     * @return list<GroupSummary>
     *
     * @throws NotAuthorizedException
     */
    public function supervisedGroupsFor(User $user): array
    {
        $lecturerId = $this->authorizeLecturer($user);
        $gate = $this->lecturerGate($user, $lecturerId);
        $summaries = $gate->summariesFor($lecturerId);

        $primaryGroups = [];
        foreach ($summaries as $summary) {
            if ($summary->supervisorsPublished && $gate->isPrimarySupervisor($summary->id, $lecturerId)) {
                $primaryGroups[] = $summary;
            }
        }

        return $primaryGroups;
    }

    /**
     * Memastikan dosen adalah Pembimbing 1 pada kelompok tertentu (AC-F06.3-04, AC-F06.6-03).
     *
     * @return array{summary: GroupSummary, lecturerId: int, lecturerName: string}
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function authorizePrimarySupervisorForGroup(int $groupId, User $user): array
    {
        $lecturerId = $this->authorizeLecturer($user);
        $gate = $this->lecturerGate($user, $lecturerId);
        $summary = $gate->summary($groupId);

        if (! $summary->supervisorsPublished || ! $gate->isPrimarySupervisor($groupId, $lecturerId)) {
            throw NotAuthorizedException::for('membuka atau memproses pengajuan kelompok yang bukan bimbingan utama Anda');
        }

        $lecturerName = trim((string) $user->name) !== ''
            ? (string) $user->name
            : SampleData::userName($lecturerId);

        return [
            'summary' => $summary,
            'lecturerId' => $lecturerId,
            'lecturerName' => $lecturerName,
        ];
    }

    /**
     * Daftar 4 tahapan asesmen untuk tab halaman Persetujuan Pembimbing 1.
     *
     * @return list<StageViewItem>
     *
     * @throws NotAuthorizedException
     */
    public function supervisorStages(User $user): array
    {
        $lecturerId = $this->authorizeLecturer($user);
        $groups = $this->supervisedGroupsFor($user);

        if ($groups === []) {
            $defaultChain = [ApprovalStep::Supervisor, ApprovalStep::Coordinator];

            return [
                new StageViewItem(SampleData::STAGE_SEMPRO, 'Seminar Proposal', 1, 'ta_1', 'TA-I', 'active', true, $defaultChain),
                new StageViewItem(self::VIRTUAL_STAGE_TA1_DEFENSE, 'Sidang TA-I', 2, 'ta_1', 'TA-I', 'locked', false, $defaultChain),
                new StageViewItem(self::VIRTUAL_STAGE_TA2_SEMINAR, 'Seminar Hasil', 3, 'ta_2', 'TA-II', 'locked', false, $defaultChain),
                new StageViewItem(SampleData::STAGE_SIDANG, 'Sidang TA-II', 4, 'ta_2', 'TA-II', 'locked', true, $defaultChain),
            ];
        }

        $baseStages = $this->stagesForGroup($groups[0]);
        $unlockedStageIds = [SampleData::STAGE_SEMPRO => true];

        // Tab tahap terbuka hanya bila sudah ada pengajuan (atau keputusan dosen) pada tahap itu; Seminar Proposal selalu
        // terbuka. Tahap aktif kelompok saja tidak cukup (temuan demo M06: Pembimbing 2 TAIF-1 sudah melihat Sidang TA-II
        // karena kelompok lain yang ia bimbing berada di tahap itu tanpa pengajuan).
        foreach ($groups as $group) {
            foreach ($baseStages as $stage) {
                if ($this->store->find($group->id, $stage->id) !== null) {
                    $unlockedStageIds[$stage->id] = true;
                }
            }
        }

        foreach ($baseStages as $stage) {
            if ($this->store->supervisorDecisionsFor($lecturerId, $stage->id) !== []) {
                $unlockedStageIds[$stage->id] = true;
            }
        }

        return array_map(
            static fn (StageViewItem $stg): StageViewItem => new StageViewItem(
                id: $stg->id,
                name: $stg->name,
                order: $stg->order,
                phaseCode: $stg->phaseCode,
                phaseLabel: $stg->phaseLabel,
                state: isset($unlockedStageIds[$stg->id]) ? 'active' : 'locked',
                isBackedByContract: $stg->isBackedByContract,
                approvalChain: $stg->approvalChain,
            ),
            $baseStages,
        );
    }

    /**
     * Jumlah antrean pengajuan yang sedang menunggu persetujuan Pembimbing 1.
     */
    public function supervisorPendingCount(User $user, ?int $stageId = null): int
    {
        try {
            $groups = $this->supervisedGroupsFor($user);
        } catch (Throwable) {
            return 0;
        }

        if ($groups === []) {
            return 0;
        }

        $groupIds = [];
        foreach ($groups as $g) {
            $groupIds[$g->id] = true;
        }

        $count = 0;
        foreach ($this->store->all() as $record) {
            if (
                isset($groupIds[$record->groupId])
                && $record->status === SubmissionStatus::PendingSupervisor
                && ($stageId === null || $record->stageId === $stageId)
            ) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Antrean pengajuan berstatus PendingSupervisor pada suatu tahap untuk Pembimbing 1 (F06.3, F06.6).
     *
     * @return list<SupervisorQueueItem>
     *
     * @throws NotAuthorizedException
     */
    public function supervisorQueueForStage(User $user, int $stageId): array
    {
        $lecturerId = $this->authorizeLecturer($user);
        $items = [];

        foreach ($this->supervisedGroupsFor($user) as $group) {
            $record = $this->store->find($group->id, $stageId);
            if ($record === null || $record->status !== SubmissionStatus::PendingSupervisor) {
                continue;
            }

            $items[] = $this->buildSupervisorQueueItem($group, $record, $lecturerId);
        }

        usort(
            $items,
            static fn (SupervisorQueueItem $a, SupervisorQueueItem $b): int => $a->submittedAt <=> $b->submittedAt,
        );

        return $items;
    }

    /**
     * Memuat detail satu pengajuan kelompok untuk diperiksa Pembimbing 1 (AC-F06.3-01, AC-F06.3-04).
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function supervisorDetailItem(User $user, int $groupId, int $stageId): ?SupervisorQueueItem
    {
        $auth = $this->authorizePrimarySupervisorForGroup($groupId, $user);
        $record = $this->store->find($groupId, $stageId);

        if ($record === null || $record->status !== SubmissionStatus::PendingSupervisor) {
            return null;
        }

        return $this->buildSupervisorQueueItem($auth['summary'], $record, $auth['lecturerId']);
    }

    /**
     * Riwayat keputusan Pembimbing 1 pada tahap tertentu (F06.6).
     *
     * @return list<SupervisorDecisionRecord>
     *
     * @throws NotAuthorizedException
     */
    public function supervisorHistoryForStage(User $user, int $stageId): array
    {
        $lecturerId = $this->authorizeLecturer($user);

        return $this->store->supervisorDecisionsFor($lecturerId, $stageId);
    }

    /**
     * Mencari satu rekaman riwayat keputusan milik Pembimbing 1 untuk modal Tinjau.
     *
     * @throws NotAuthorizedException
     */
    public function findSupervisorDecision(User $user, string $decisionId): ?SupervisorDecisionRecord
    {
        $lecturerId = $this->authorizeLecturer($user);

        return $this->store->findSupervisorDecision($decisionId, $lecturerId);
    }

    /**
     * Daftar 7 berkas pengajuan yang diperiksa Pembimbing 1 sesuai prototipe PageDsnPersetujuan (F06.3).
     *
     * @return list<SupervisorReviewFileRow>
     */
    public function supervisorReviewFiles(
        GroupSummary $group,
        int $stageId,
        ?AssessmentSubmissionRecord $submission = null,
    ): array {
        $code = $group->officialCode;
        $isTa2 = $stageId === SampleData::STAGE_SIDANG || $stageId === self::VIRTUAL_STAGE_TA2_SEMINAR;
        $formPhase = $isTa2 ? 'TA-II' : 'TA-I';
        $formCode = $isTa2 ? 'TA2' : 'TA1';

        $customProposalName = null;
        $customProposalSize = null;
        if ($submission !== null) {
            $cycleFiles = $submission->currentCycleFiles();
            if (count($cycleFiles) === 1) {
                $customProposalName = $cycleFiles[0]->originalName;
                $customProposalSize = $cycleFiles[0]->formattedSize();
            }
        }

        if ($isTa2) {
            return [
                new SupervisorReviewFileRow('naskah_ta', 'Laporan Tugas Akhir', $customProposalName ?? "Laporan_TA_{$code}_v3.pdf", $customProposalSize ?? '1 KB', SampleData::documentFileId($group->id, 3)),
                new SupervisorReviewFileRow('la_mom', 'LA MoM Sidang TA-II', "TA2_LA_MoM_Sidang_{$code}.pdf", '1 KB'),
                new SupervisorReviewFileRow('surat_siap_maju', 'Surat Pernyataan Siap Maju', "TA2_Surat_Pernyataan_Siap_Maju_{$code}.pdf", '1 KB'),
                new SupervisorReviewFileRow('slide_presentasi', 'Slide Presentasi (EN)', "TA2_Slide_Presentasi_{$code}.pdf", '1 KB'),
                new SupervisorReviewFileRow('turnitin', 'Hasil Turnitin (similarity)', "Turnitin_Laporan_TA_{$code}_v3.pdf", '1 KB', SampleData::proofFileId('turnitin', $group->id, 3)),
                new SupervisorReviewFileRow('genai', 'Hasil deteksi GenAI', "GenAI_Laporan_TA_{$code}_v3.pdf", '1 KB', SampleData::proofFileId('genai', $group->id, 3)),
            ];
        }

        return [
            new SupervisorReviewFileRow('proposal_ta', 'Proposal TA', $customProposalName ?? "Proposal_{$code}_v3.pdf", $customProposalSize ?? '1 KB', SampleData::documentFileId($group->id, 1)),
            new SupervisorReviewFileRow('la_mom', 'LA MoM Sempro', "Sempro_LA_MoM_Sempro_{$code}.pdf", '1 KB'),
            new SupervisorReviewFileRow('surat_siap_maju', 'Surat Pernyataan Siap Maju', "Sempro_Surat_Pernyataan_Siap_Maju_{$code}.pdf", '1 KB'),
            new SupervisorReviewFileRow('slide_presentasi', 'Slide Presentasi (EN)', "Sempro_Slide_Presentasi_{$code}.pdf", '1 KB'),
            new SupervisorReviewFileRow('turnitin', 'Hasil Turnitin (similarity)', "Turnitin_Proposal_{$code}_v3.pdf", '1 KB', SampleData::proofFileId('turnitin', $group->id, 1)),
            new SupervisorReviewFileRow('genai', 'Hasil deteksi GenAI', "GenAI_Proposal_{$code}_v3.pdf", '1 KB', SampleData::proofFileId('genai', $group->id, 1)),
        ];
    }

    /**
     * Persetujuan Layak/Siap Maju oleh Pembimbing 1 -> meneruskan ke Koordinator TA (F06.3: AC-F06.3-02).
     *
     * @param  array<string, string>  $fileMarks
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     * @throws ValidationException
     * @throws RuleViolationException
     */
    public function approveBySupervisor(
        int $groupId,
        int $stageId,
        User $user,
        array $fileMarks,
    ): AssessmentSubmissionRecord {
        $auth = $this->authorizePrimarySupervisorForGroup($groupId, $user);
        $summary = $auth['summary'];
        $lecturerId = $auth['lecturerId'];
        $lecturerName = $auth['lecturerName'];

        $existing = $this->store->find($groupId, $stageId);
        if ($existing === null || $existing->status !== SubmissionStatus::PendingSupervisor) {
            throw RuleViolationException::because([
                new Reason('submission_not_pending_supervisor', 'Pengajuan kelompok ini tidak sedang menunggu persetujuan Dosen Pembimbing.'),
            ]);
        }

        $reviewFiles = $this->supervisorReviewFiles($summary, $stageId, $existing);
        foreach ($reviewFiles as $file) {
            if (($fileMarks[$file->key] ?? null) !== 'setujui') {
                throw ValidationException::withMessages([
                    'berkas' => 'Seluruh berkas pengajuan wajib diperiksa dan ditandai Setujui sebelum menyetujui Layak/Siap Maju.',
                ]);
            }
        }

        $transition = $this->workflow->approve($existing->status, $existing->approvalChain);
        $now = new DateTimeImmutable;
        $stageName = $this->stageNameFor($summary, $stageId);

        $updated = new AssessmentSubmissionRecord(
            id: $existing->id,
            groupId: $existing->groupId,
            stageId: $existing->stageId,
            attemptNo: $existing->attemptNo,
            cycle: $existing->cycle,
            status: $transition->to,
            approvalChain: $existing->approvalChain,
            submittedBy: $existing->submittedBy,
            submittedByName: $existing->submittedByName,
            submittedAt: $existing->submittedAt,
            note: $existing->note,
            rejectedBy: null,
            rejectedStep: null,
            rejectedAt: null,
            rejectionNote: null,
            files: $existing->files,
            gateChecks: $existing->gateChecks,
            history: [
                ...$existing->history,
                new SubmissionHistoryEntry(
                    cycle: $existing->cycle,
                    actorName: $lecturerName,
                    stepLabel: 'Dosen Pembimbing',
                    action: 'Disetujui Layak/Siap Maju · Diteruskan ke Koordinator TA',
                    tone: 'success',
                    occurredAt: $now,
                    note: 'Semua berkas ditandai disetujui.',
                ),
            ],
        );

        $this->store->save($updated);
        $this->store->appendSupervisorDecision(new SupervisorDecisionRecord(
            id: "dec-{$updated->id}-c{$updated->cycle}-".substr(md5((string) microtime(true)), 0, 6),
            submissionId: $updated->id,
            cycle: $updated->cycle,
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            title: $summary->currentTitle ?? 'Judul Tugas Akhir',
            memberNames: array_values(array_map(static fn ($m): string => $m->name, $summary->members)),
            stageId: $stageId,
            stageName: $stageName,
            decidedByUserId: $lecturerId,
            decidedByName: $lecturerName,
            decidedAt: $now,
            approved: true,
            note: null,
            fileMarks: $fileMarks,
            files: $reviewFiles,
            rejectedFileLabels: [],
        ));

        $this->notifyAfterSupervisorDecision($summary, $stageName, $updated, approved: true, note: null);

        return $updated;
    }

    /**
     * Penolakan pengajuan oleh Pembimbing 1 dengan catatan wajib (F06.3 AC-F06.3-03, F06.5 AC-F06.5-01).
     *
     * @param  array<string, string>  $fileMarks
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     * @throws ValidationException
     * @throws RuleViolationException
     */
    public function rejectBySupervisor(
        int $groupId,
        int $stageId,
        User $user,
        ?string $note,
        array $fileMarks = [],
    ): AssessmentSubmissionRecord {
        $auth = $this->authorizePrimarySupervisorForGroup($groupId, $user);
        $summary = $auth['summary'];
        $lecturerId = $auth['lecturerId'];
        $lecturerName = $auth['lecturerName'];

        $existing = $this->store->find($groupId, $stageId);
        if ($existing === null || $existing->status !== SubmissionStatus::PendingSupervisor) {
            throw RuleViolationException::because([
                new Reason('submission_not_pending_supervisor', 'Pengajuan kelompok ini tidak sedang menunggu persetujuan Dosen Pembimbing.'),
            ]);
        }

        $reviewFiles = $this->supervisorReviewFiles($summary, $stageId, $existing);
        $rejectedFileLabels = [];
        foreach ($reviewFiles as $file) {
            if (($fileMarks[$file->key] ?? null) === 'tolak') {
                $rejectedFileLabels[] = $file->label;
            }
        }

        if ($fileMarks !== [] && $rejectedFileLabels === []) {
            throw ValidationException::withMessages([
                'berkas' => 'Tandai minimal satu berkas sebagai Tolak sebelum mengembalikan pengajuan.',
            ]);
        }

        // Validasi catatan wajib & transisi status via SubmissionWorkflow::reject (AC-F06.5-01).
        $updated = $this->reject($groupId, $stageId, $lecturerName, $note);
        $stageName = $this->stageNameFor($summary, $stageId);

        $this->store->appendSupervisorDecision(new SupervisorDecisionRecord(
            id: "dec-{$updated->id}-c{$updated->cycle}-".substr(md5((string) microtime(true)), 0, 6),
            submissionId: $updated->id,
            cycle: $updated->cycle,
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            title: $summary->currentTitle ?? 'Judul Tugas Akhir',
            memberNames: array_values(array_map(static fn ($m): string => $m->name, $summary->members)),
            stageId: $stageId,
            stageName: $stageName,
            decidedByUserId: $lecturerId,
            decidedByName: $lecturerName,
            decidedAt: $updated->rejectedAt ?? new DateTimeImmutable,
            approved: false,
            note: $updated->rejectionNote,
            fileMarks: $fileMarks,
            files: $reviewFiles,
            rejectedFileLabels: $rejectedFileLabels,
        ));

        $this->notifyAfterSupervisorDecision($summary, $stageName, $updated, approved: false, note: $updated->rejectionNote);

        return $updated;
    }

    /**
     * Menyiapkan 1 pengajuan contoh berstatus PendingSupervisor untuk simulasi pratinjau lokal Pembimbing 1.
     */
    public function ensureDemoSupervisorQueue(User $user): ?SupervisorQueueItem
    {
        if (! app()->environment(['local', 'testing'])) {
            return null;
        }

        $groups = $this->supervisedGroupsFor($user);
        if ($groups === []) {
            return null;
        }

        $targetGroup = $groups[0];
        $activeStage = $this->activeStageForGroup($targetGroup);
        $existing = $this->store->find($targetGroup->id, $activeStage->id);

        if ($existing === null || $existing->status !== SubmissionStatus::PendingSupervisor) {
            $submitter = $targetGroup->members[0] ?? null;
            $submittedBy = $submitter?->studentId ?? SampleData::M1;
            $submittedByName = $submitter?->name ?? SampleData::userName(SampleData::M1);
            $now = new DateTimeImmutable;
            $gate = $this->gateService->evaluate($targetGroup->id, $activeStage->id, 1);

            $files = [];
            foreach ($this->supervisorReviewFiles($targetGroup, $activeStage->id) as $idx => $row) {
                $fileId = $row->fileId ?? (9500 + $idx);
                $files[] = new SubmissionFileRecord(
                    id: $fileId,
                    cycle: 1,
                    fileId: $fileId,
                    label: $row->label,
                    originalName: $row->fileName,
                    storedName: $row->fileName,
                    sizeBytes: 1024,
                    checksumSha256: hash('sha256', $row->fileName),
                    uploadedBy: $submittedBy,
                    uploadedByName: $submittedByName,
                    uploadedAt: $now,
                );
            }

            $record = new AssessmentSubmissionRecord(
                id: $this->store->nextSubmissionId(),
                groupId: $targetGroup->id,
                stageId: $activeStage->id,
                attemptNo: 1,
                cycle: 1,
                status: SubmissionStatus::PendingSupervisor,
                approvalChain: $activeStage->approvalChain !== []
                    ? $activeStage->approvalChain
                    : [ApprovalStep::Supervisor, ApprovalStep::Coordinator],
                submittedBy: $submittedBy,
                submittedByName: $submittedByName,
                submittedAt: $now,
                note: null,
                files: $files,
                gateChecks: [$gate],
                history: [
                    new SubmissionHistoryEntry(
                        cycle: 1,
                        actorName: $submittedByName,
                        stepLabel: 'Mahasiswa',
                        action: "Mengirim pengajuan {$activeStage->name}",
                        tone: 'info',
                        occurredAt: $now,
                        note: 'Berkas siap untuk diajukan.',
                    ),
                    new SubmissionHistoryEntry(
                        cycle: 1,
                        actorName: 'Sistem (Gate Otomatis)',
                        stepLabel: 'Gate Kelayakan',
                        action: 'Lolos Gate Otomatis · Masuk antrean Dosen Pembimbing',
                        tone: 'success',
                        occurredAt: $now,
                        note: 'Dokumen lengkap, similarity lolos, dan bimbingan cukup.',
                    ),
                ],
            );

            $this->store->save($record);
        }

        return $this->supervisorDetailItem($user, $targetGroup->id, $activeStage->id);
    }

    public function clearDemoState(): void
    {
        if (app()->environment(['local', 'testing'])) {
            $this->store->clear();
        }
    }

    private function notifySupervisors(
        GroupSummary $group,
        StageViewItem $stage,
        AssessmentSubmissionRecord $record,
        bool $isResubmit,
    ): void {
        try {
            $prefix = $isResubmit ? 'Pengajuan ulang' : 'Pengajuan baru';

            // Temuan demo 28: pengajuan ulang yang kembali ke Koordinator TA diberitahukan ke Koordinator.
            if ($record->status === SubmissionStatus::PendingCoordinator) {
                $this->notifications->notifyGroup(
                    $group->id,
                    [GroupRole::Coordinator],
                    new NotificationData(
                        type: 'm2.submission.pending_coordinator',
                        title: "{$prefix} {$stage->name} · {$group->officialCode}",
                        body: "Kelompok {$group->officialCode} telah memperbaiki pengajuan {$stage->name} dan menunggu approval Anda.",
                        routeName: 'm2.submissions.group',
                        routeParams: ['group' => $group->id],
                        dedupeKey: "m2-sub-koor-{$record->id}-c{$record->cycle}",
                    ),
                );

                return;
            }

            if ($record->status !== SubmissionStatus::PendingSupervisor) {
                return;
            }

            $this->notifications->notifyGroup(
                $group->id,
                [GroupRole::PrimarySupervisor, GroupRole::SecondarySupervisor],
                new NotificationData(
                    type: 'm2.submission.pending_supervisor',
                    title: "{$prefix} {$stage->name} · {$group->officialCode}",
                    body: "Kelompok {$group->officialCode} telah lolos gate kelayakan otomatis dan menunggu persetujuan Siap Maju Anda.",
                    routeName: 'm2.submissions.group',
                    routeParams: ['group' => $group->id],
                    dedupeKey: "m2-sub-{$record->id}-c{$record->cycle}",
                ),
            );
        } catch (Throwable) {
            // Kegagalan layanan notifikasi tidak membatalkan transaksi pengajuan yang sudah lolos gate.
        }
    }

    private function activeStageIdForGroup(GroupSummary $group, GroupConfigSnapshot $snapshot): int
    {
        $override = $this->store->activeStageOverride($group->id);
        if ($override !== null) {
            return $override;
        }

        $progress = $this->activeStageFromAssessments($group->id, $snapshot);
        if ($progress !== null) {
            return $progress;
        }

        // Penguji ditetapkan sebelum Seminar Proposal, jadi adanya penguji saja tidak memajukan tahap.
        // Hanya kelompok yang di SampleData memang sudah di Sidang TA-II (TAIF-4) yang dimajukan.
        $hasExaminers = false;
        foreach ($group->lecturers as $lecturer) {
            if ($lecturer->role === GroupRole::Examiner1 || $lecturer->role === GroupRole::Examiner2) {
                $hasExaminers = true;
                break;
            }
        }

        if ($hasExaminers && (SampleData::group($group->id)['examiners'] ?? null) !== null && $this->hasStageId($snapshot, SampleData::STAGE_SIDANG)) {
            return SampleData::STAGE_SIDANG;
        }

        return $snapshot->stages[0]->id ?? SampleData::STAGE_SEMPRO;
    }

    /**
     * Temuan demo 27: tahap aktif maju setelah tahap sebelumnya tuntas, yaitu hasil sidang Lulus Tanpa Perbaikan,
     * atau Lulus Dengan Perbaikan dan revisinya sudah disetujui seluruh dosen. Tidak Lulus (ulang) dan revisi yang
     * belum selesai menahan kelompok di tahap itu. Null bila belum ada tahap yang tuntas (pakai aturan bawaan).
     */
    private function activeStageFromAssessments(int $groupId, GroupConfigSnapshot $snapshot): ?int
    {
        if (config('modul1.contracts') === 'fake') {
            return null;
        }

        $stages = $snapshot->stages;
        usort($stages, static fn ($a, $b): int => $a->order <=> $b->order);
        $stages = array_values(array_filter($stages, static fn ($s): bool => $s->isActive
            && mb_strtolower(trim($s->name)) !== 'artefak akhir'));

        $clearedAny = false;

        try {
            foreach ($stages as $stage) {
                $result = DB::table('assessment_results as ar')
                    ->join('assessment_schedules as sc', 'sc.id', '=', 'ar.assessment_schedule_id')
                    ->join('assessment_submissions as su', 'su.id', '=', 'sc.assessment_submission_id')
                    ->where('su.ta_group_id', $groupId)->where('su.stage_id', $stage->id)
                    ->orderByDesc('ar.id')
                    ->first(['ar.id', 'ar.outcome']);

                $cleared = $result !== null && match ((string) $result->outcome) {
                    'passed_without_revision' => true,
                    'passed_with_revision' => DB::table('revisions')
                        ->where('assessment_result_id', $result->id)->where('status', 'completed')->exists(),
                    default => false,
                };

                if (! $cleared) {
                    return $clearedAny ? $stage->id : null;
                }

                $clearedAny = true;
            }
        } catch (Throwable) {
            return null;
        }

        // Semua tahap asesmen tuntas: tetap di tahap terakhir.
        return $clearedAny ? ($stages[count($stages) - 1]->id ?? null) : null;
    }

    private function hasStageId(GroupConfigSnapshot $snapshot, int $stageId): bool
    {
        foreach ($snapshot->stages as $stage) {
            if ($stage->id === $stageId) {
                return true;
            }
        }

        return false;
    }

    private function isTwoStageSampleSnapshot(GroupConfigSnapshot $snapshot): bool
    {
        return count($snapshot->stages) === 2
            && $snapshot->stages[0]->id === SampleData::STAGE_SEMPRO
            && $snapshot->stages[0]->name === 'Seminar Proposal'
            && $snapshot->stages[1]->id === SampleData::STAGE_SIDANG
            && $snapshot->stages[1]->name === 'Sidang TA-II';
    }

    /**
     * Memetakan langkah approval konfigurasi ke enum ApprovalStep Modul 2 (tanpa BAAF sesuai PRD v2.0 AC-F06.4-03).
     *
     * @param  list<ContractApprovalStep>  $steps
     * @return list<ApprovalStep>
     */
    private function mapApprovalChain(array $steps): array
    {
        $mapped = [];
        foreach ($steps as $step) {
            $enum = match ($step->approverRole) {
                'supervisor' => ApprovalStep::Supervisor,
                'coordinator' => ApprovalStep::Coordinator,
                default => null,
            };
            if ($enum !== null && ! in_array($enum, $mapped, true)) {
                $mapped[] = $enum;
            }
        }

        return $mapped !== [] ? $mapped : [ApprovalStep::Supervisor, ApprovalStep::Coordinator];
    }

    private function formatPhaseLabel(string $phase): string
    {
        return match ($phase) {
            'ta_1' => 'TA-I',
            'ta_2' => 'TA-II',
            default => strtoupper(str_replace('_', '-', $phase)),
        };
    }

    private function snapshotForGroup(int $groupId): GroupConfigSnapshot
    {
        try {
            return $this->configurations->snapshotForGroup($groupId);
        } catch (ResourceNotFoundException $e) {
            if (app()->environment('local') && SampleData::group($groupId) !== null) {
                return (new FakeConfigurationReader)->snapshotForGroup($groupId);
            }

            throw $e;
        }
    }

    private function summaryForGroup(int $groupId, User $user): GroupSummary
    {
        try {
            return $this->groupAccess->summary($groupId);
        } catch (ResourceNotFoundException $e) {
            if ($this->isLocalDemoStudent($user) && SampleData::group($groupId) !== null) {
                return (new FakeGroupAccessGate)->summary($groupId);
            }

            throw $e;
        }
    }

    private function summaryWithLocalFallback(int $groupId): GroupSummary
    {
        try {
            return $this->groupAccess->summary($groupId);
        } catch (ResourceNotFoundException) {
            return (new FakeGroupAccessGate)->summary($groupId);
        }
    }

    private function gateForGroup(int $groupId, User $user): GroupAccessGate
    {
        try {
            $this->groupAccess->summary($groupId);

            return $this->groupAccess;
        } catch (ResourceNotFoundException) {
            if ($this->isLocalDemoStudent($user) && SampleData::group($groupId) !== null) {
                return new FakeGroupAccessGate;
            }

            return $this->groupAccess;
        }
    }

    private function effectiveActorId(User $user, int $groupId): int
    {
        $userId = (int) $user->id;
        if ($this->isLocalDemoStudent($user) && $groupId === 1) {
            try {
                if ($this->groupAccess->isMember(1, $userId)) {
                    return $userId;
                }
            } catch (ResourceNotFoundException) {
                // Gunakan ID contoh SampleData::M1 untuk akun demo lokal '11322001'.
            }

            return SampleData::M1;
        }

        return $userId;
    }

    private function isLocalDemoStudent(User $user): bool
    {
        return app()->environment('local')
            && in_array(strtolower((string) $user->username), ['11322001', '11s22001'], true);
    }

    private function isLocalDemoLecturer(User $user): bool
    {
        return app()->environment('local')
            && in_array(strtolower((string) $user->username), ['dosen.demo', 'rina.siregar', 'rosni.panjaitan'], true);
    }

    private function effectiveLecturerId(User $user): int
    {
        $userId = (int) $user->id;
        if ($this->isLocalDemoLecturer($user)) {
            try {
                if ($this->groupAccess->summariesFor($userId) !== []) {
                    return $userId;
                }
            } catch (Throwable) {
                // Fallback ke ID contoh SampleData::D1 untuk akun dosen demo lokal.
            }

            return SampleData::D1;
        }

        return $userId;
    }

    private function lecturerGate(User $user, int $lecturerId): GroupAccessGate
    {
        try {
            if ($this->groupAccess->summariesFor($lecturerId) !== []) {
                return $this->groupAccess;
            }
        } catch (Throwable) {
            // Lanjut ke fallback lokal bila tabel kelompok belum di-seed.
        }

        if ($this->isLocalDemoLecturer($user)) {
            return new FakeGroupAccessGate;
        }

        return $this->groupAccess;
    }

    /**
     * Rincian pengajuan kelompok (anggota, pembimbing, 7 berkas) untuk pemeriksa selain Pembimbing 1,
     * mis. approval akhir Koordinator TA (F06.4).
     */
    public function reviewItemFor(GroupSummary $group, AssessmentSubmissionRecord $record): SupervisorQueueItem
    {
        return $this->buildSupervisorQueueItem($group, $record, 0);
    }

    private function buildSupervisorQueueItem(
        GroupSummary $group,
        AssessmentSubmissionRecord $record,
        int $lecturerId,
    ): SupervisorQueueItem {
        $studyProgramCode = 'S1IF';
        try {
            $studyProgramCode = $this->periods->studyProgram($group->studyProgramId)->code;
        } catch (Throwable) {
            // Fallback ke kode prodi default S1IF.
        }

        $members = [];
        $memberNames = [];
        foreach ($group->members as $member) {
            $memberNames[] = $member->name;
            $members[] = [
                'id' => $member->studentId,
                'name' => $member->name,
                'nim' => strtoupper($member->username),
                'classLabel' => 'IF-22',
                'initials' => Menu::initials($member->name),
            ];
        }

        $primarySupervisor = $this->lecturerNameByRole($group, GroupRole::PrimarySupervisor)
            ?? ($lecturerId > 0 ? SampleData::userName($lecturerId) : '—');
        $secondarySupervisor = $this->lecturerNameByRole($group, GroupRole::SecondarySupervisor);
        $stageName = $this->stageNameFor($group, $record->stageId);

        return new SupervisorQueueItem(
            submissionId: $record->id,
            cycle: $record->cycle,
            groupId: $group->id,
            groupCode: $group->officialCode,
            studyProgramCode: $studyProgramCode,
            title: $group->currentTitle ?? 'Judul Tugas Akhir',
            field: 'Rekayasa Perangkat Lunak',
            members: $members,
            memberNames: $memberNames,
            primarySupervisor: $primarySupervisor,
            secondarySupervisor: $secondarySupervisor,
            stageId: $record->stageId,
            stageName: $stageName,
            submittedAt: $record->submittedAt,
            files: $this->supervisorReviewFiles($group, $record->stageId, $record),
            studentNote: $record->note,
        );
    }

    public function stageNameFor(GroupSummary $group, int $stageId): string
    {
        foreach ($this->stagesForGroup($group) as $stage) {
            if ($stage->id === $stageId) {
                return $stage->name;
            }
        }

        return $stageId === SampleData::STAGE_SIDANG ? 'Sidang TA-II' : 'Seminar Proposal';
    }

    private function notifyAfterSupervisorDecision(
        GroupSummary $group,
        string $stageName,
        AssessmentSubmissionRecord $record,
        bool $approved,
        ?string $note,
    ): void {
        try {
            if ($approved) {
                $this->notifications->notifyGroup(
                    $group->id,
                    [GroupRole::Member],
                    new NotificationData(
                        type: 'm2.submission.approved_supervisor',
                        title: "Siap Maju {$stageName} disetujui Pembimbing · {$group->officialCode}",
                        body: "Dosen Pembimbing telah menyetujui Layak/Siap Maju {$stageName}. Pengajuan diteruskan ke Koordinator TA.",
                        routeName: 'm2.submissions.index',
                        routeParams: [],
                        dedupeKey: "m2-sub-pbb-ok-{$record->id}-c{$record->cycle}",
                    ),
                );

                $this->notifications->notifyGroup(
                    $group->id,
                    [GroupRole::Coordinator],
                    new NotificationData(
                        type: 'm2.submission.pending_coordinator',
                        title: "Menunggu Approval {$stageName} · {$group->officialCode}",
                        body: "Pengajuan {$stageName} kelompok {$group->officialCode} telah disetujui Dosen Pembimbing dan menunggu approval Anda.",
                        routeName: 'm2.submissions.group',
                        routeParams: ['group' => $group->id],
                        dedupeKey: "m2-sub-koor-{$record->id}-c{$record->cycle}",
                    ),
                );

                return;
            }

            $this->notifications->notifyGroup(
                $group->id,
                [GroupRole::Member],
                new NotificationData(
                    type: 'm2.submission.rejected_supervisor',
                    title: "Pengajuan {$stageName} dikembalikan Pembimbing · {$group->officialCode}",
                    body: 'Catatan Pembimbing: '.($note ?? 'Perbaiki berkas pengajuan lalu ajukan ulang.'),
                    routeName: 'm2.submissions.index',
                    routeParams: [],
                    dedupeKey: "m2-sub-pbb-no-{$record->id}-c{$record->cycle}",
                ),
            );
        } catch (Throwable) {
            // Kegagalan layanan notifikasi tidak membatalkan keputusan yang telah disimpan.
        }
    }

    private function requestSimulationScenario(): ?string
    {
        if (! app()->environment(['local', 'testing']) || ! app()->bound('request')) {
            return null;
        }

        $simulasi = trim((string) request()->query('simulasi', ''));
        if ($simulasi !== '') {
            return $simulasi;
        }

        if (strtolower(trim((string) request()->query('gate', ''))) === 'gagal') {
            return 'gate-gagal';
        }

        return null;
    }

    private function safeFileMetadata(int $fileId, int $actorId): ?FileMetadata
    {
        try {
            return $this->fileAccess->metadata($fileId, $actorId);
        } catch (Throwable) {
            if (app()->environment('local')) {
                try {
                    return (new FakeFileAccessService)->metadata($fileId, $actorId);
                } catch (Throwable) {
                    return null;
                }
            }

            return null;
        }
    }

    private function resolveDisplayFileName(?FileMetadata $meta, string $fallbackName, bool $uploaded): string
    {
        if (! $uploaded) {
            return $fallbackName;
        }

        if ($meta !== null && ! preg_match('/^dokumen_\d+\.pdf$/i', $meta->originalName)) {
            return $meta->originalName;
        }

        return $fallbackName;
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.').' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }
}
