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
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;
use App\Contracts\Modul1\Fakes\FakeConfigurationReader;
use App\Contracts\Modul1\Fakes\FakeDocumentReader;
use App\Contracts\Modul1\Fakes\FakeExaminerCandidateProvider;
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
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\GateCheckResult;
use App\Modules\Modul2\Features\Submissions\Data\StageDocumentRow;
use App\Modules\Modul2\Features\Submissions\Data\StageViewItem;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionFileRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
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
        private readonly ExaminerCandidateProvider $examinerCandidates,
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

            return array_map(
                fn (array $s): StageViewItem => new StageViewItem(
                    id: $s['id'],
                    name: $s['name'],
                    order: $s['order'],
                    phaseCode: $s['phase'],
                    phaseLabel: $this->formatPhaseLabel($s['phase']),
                    state: $s['order'] < $activeOrder ? 'completed' : ($s['order'] === $activeOrder ? 'active' : 'locked'),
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

        return array_map(
            fn (StageConfig $s): StageViewItem => new StageViewItem(
                id: $s->id,
                name: $s->name,
                order: $s->order,
                phaseCode: $s->phase,
                phaseLabel: $this->formatPhaseLabel($s->phase),
                state: $s->order < $activeOrder ? 'completed' : ($s->order === $activeOrder ? 'active' : 'locked'),
                isBackedByContract: true,
                approvalChain: $this->mapApprovalChain($s->approvalSteps),
            ),
            $stages,
        );
    }

    public function activeStageForGroup(GroupSummary $group): StageViewItem
    {
        $stages = $this->stagesForGroup($group);
        foreach ($stages as $stage) {
            if ($stage->isActive()) {
                return $stage;
            }
        }

        return $stages[0];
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
     * Nama Penguji 1 & Penguji 2 untuk banner info tahap siap diajukan (F06.1).
     *
     * @return array{0: ?string, 1: ?string}
     */
    public function examinerPairForBanner(GroupSummary $group): array
    {
        $examiner1 = $this->lecturerNameByRole($group, GroupRole::Examiner1);
        $examiner2 = $this->lecturerNameByRole($group, GroupRole::Examiner2);

        if ($examiner1 !== null && $examiner2 !== null) {
            return [$examiner1, $examiner2];
        }

        if (! $group->supervisorsPublished) {
            return [$examiner1, $examiner2];
        }

        try {
            $candidates = $this->examinerCandidates->candidatesFor($group->id);
        } catch (Throwable) {
            $candidates = app()->environment('local') && SampleData::group($group->id) !== null
                ? (new FakeExaminerCandidateProvider)->candidatesFor($group->id)
                : [];
        }

        if (count($candidates) >= 2) {
            return [
                $examiner1 ?? $candidates[0]->name,
                $examiner2 ?? $candidates[1]->name,
            ];
        }

        return [$examiner1, $examiner2];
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
            $transition = $this->workflow->resubmit($existing->status, $chain, $cleanNote);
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
                    action: 'Lolos Gate Otomatis (pengajuan ulang) · Diteruskan ke Dosen Pembimbing',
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

    private function notifySupervisors(
        GroupSummary $group,
        StageViewItem $stage,
        AssessmentSubmissionRecord $record,
        bool $isResubmit,
    ): void {
        try {
            $prefix = $isResubmit ? 'Pengajuan ulang' : 'Pengajuan baru';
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

        // Pada SampleData, kelompok yang sudah punya dewan penguji (mis. TAIF-4) berada pada Sidang TA-II.
        $hasExaminers = false;
        foreach ($group->lecturers as $lecturer) {
            if ($lecturer->role === GroupRole::Examiner1 || $lecturer->role === GroupRole::Examiner2) {
                $hasExaminers = true;
                break;
            }
        }

        if ($hasExaminers && $this->hasStageId($snapshot, SampleData::STAGE_SIDANG)) {
            return SampleData::STAGE_SIDANG;
        }

        return $snapshot->stages[0]->id ?? SampleData::STAGE_SEMPRO;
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
