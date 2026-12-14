<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Fakes\FakeGroupAccessGate;
use App\Contracts\Modul1\Fakes\SampleData;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\CoordinatorQueueItem;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionFileRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Data\SupervisorDecisionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SupervisorReviewFileRow;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Approval akhir pengajuan seminar/sidang oleh Koordinator TA (F06.4 — PageKoorApproval, Figma K12, K26–K28).
 *
 * Antrean = pengajuan berstatus PendingCoordinator (sudah disetujui Pembimbing 1) pada kelompok prodi
 * yang dikoordinasi pengguna. Penanda berkas: 'lengkap' | 'tidak_lengkap'.
 */
final class CoordinatorApprovalService
{
    public const MARK_COMPLETE = 'lengkap';

    public const MARK_INCOMPLETE = 'tidak_lengkap';

    /** Tab kegiatan asesmen pada halaman, berurutan. */
    public const TABS = [
        'sempro' => 'Seminar Proposal',
        'ta1' => 'Sidang TA-I',
        'semhas' => 'Seminar Hasil',
        'ta2' => 'Sidang TA-II',
    ];

    /** Kelompok yang dicoba saat menyiapkan antrean simulasi lokal (?simulasi=antrean). */
    private const DEMO_GROUP_CANDIDATES = [1, 2, 4, 5, 6, 7, 8, 9, 10];

    private const DEMO_QUEUE_SIZE = 3;

    public function __construct(
        private readonly SubmissionService $submissions,
        private readonly SubmissionStore $store,
        private readonly SubmissionWorkflow $workflow,
        private readonly GroupAccessGate $groupAccess,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Hanya akun Koordinator TA yang boleh membuka halaman Approval Pengajuan.
     *
     * @throws NotAuthorizedException
     */
    public function authorizeCoordinator(User $user): int
    {
        $type = $user->account_type;
        if (is_string($type)) {
            $type = AccountType::tryFrom($type);
        }

        if ($type !== AccountType::Coordinator) {
            throw NotAuthorizedException::for('membuka halaman approval pengajuan Koordinator TA');
        }

        return (int) $user->id;
    }

    /**
     * Memastikan kelompok berada di prodi yang dikoordinasi pengguna.
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function authorizeGroup(User $user, int $groupId): GroupSummary
    {
        $coordinatorId = $this->authorizeCoordinator($user);

        try {
            $summary = $this->groupAccess->summary($groupId);
        } catch (ResourceNotFoundException $e) {
            // Pratinjau lokal: pengajuan contoh dibuat untuk kelompok SampleData yang belum ada di database.
            if (app()->environment('local') && SampleData::group($groupId) !== null) {
                return (new FakeGroupAccessGate)->summary($groupId);
            }

            throw $e;
        }

        if (! $this->groupAccess->isCoordinatorOf($groupId, $coordinatorId)) {
            throw NotAuthorizedException::for('memproses pengajuan kelompok di luar prodi yang Anda koordinasi');
        }

        return $summary;
    }

    /**
     * Semua pengajuan yang menunggu approval Koordinator, urut waktu pengajuan.
     *
     * @return list<CoordinatorQueueItem>
     *
     * @throws NotAuthorizedException
     */
    public function pendingItems(User $user): array
    {
        $this->authorizeCoordinator($user);
        $items = [];

        foreach ($this->store->all() as $record) {
            if ($record->status !== SubmissionStatus::PendingCoordinator) {
                continue;
            }

            try {
                $summary = $this->authorizeGroup($user, $record->groupId);
            } catch (ResourceNotFoundException|NotAuthorizedException) {
                continue;
            }

            $items[] = $this->buildItem($summary, $record);
        }

        usort(
            $items,
            static fn (CoordinatorQueueItem $a, CoordinatorQueueItem $b): int => $a->detail->submittedAt <=> $b->detail->submittedAt,
        );

        return $items;
    }

    /**
     * Jumlah antrean per tab kegiatan.
     *
     * @param  list<CoordinatorQueueItem>  $items
     * @return array<string, int>
     */
    public function countsByTab(array $items): array
    {
        $counts = array_fill_keys(array_keys(self::TABS), 0);
        foreach ($items as $item) {
            $counts[$item->tab]++;
        }

        return $counts;
    }

    /**
     * Rincian satu pengajuan yang sedang menunggu approval; null bila sudah diproses.
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function detailItem(User $user, int $groupId, int $stageId): ?CoordinatorQueueItem
    {
        $summary = $this->authorizeGroup($user, $groupId);
        $record = $this->store->find($groupId, $stageId);

        if ($record === null || $record->status !== SubmissionStatus::PendingCoordinator) {
            return null;
        }

        return $this->buildItem($summary, $record);
    }

    /**
     * Riwayat keputusan Koordinator pada satu tab kegiatan.
     *
     * @return list<SupervisorDecisionRecord>
     *
     * @throws NotAuthorizedException
     */
    public function historyForTab(User $user, string $tab): array
    {
        $coordinatorId = $this->authorizeCoordinator($user);

        return array_values(array_filter(
            $this->store->coordinatorDecisionsFor($coordinatorId),
            fn (SupervisorDecisionRecord $d): bool => $this->tabFor($d->stageName, $d->stageId) === $tab,
        ));
    }

    /**
     * @throws NotAuthorizedException
     */
    public function findDecision(User $user, string $decisionId): ?SupervisorDecisionRecord
    {
        return $this->store->findCoordinatorDecision($decisionId, $this->authorizeCoordinator($user));
    }

    /**
     * Setujui pengajuan: semua berkas wajib ditandai Lengkap; status menjadi Disetujui.
     *
     * @param  array<string, string>  $fileMarks
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     * @throws ValidationException
     * @throws RuleViolationException
     */
    public function approve(User $user, int $groupId, int $stageId, array $fileMarks): AssessmentSubmissionRecord
    {
        $summary = $this->authorizeGroup($user, $groupId);
        $existing = $this->pendingRecord($groupId, $stageId);
        $reviewFiles = $this->submissions->supervisorReviewFiles($summary, $stageId, $existing);

        foreach ($reviewFiles as $file) {
            if (($fileMarks[$file->key] ?? null) !== self::MARK_COMPLETE) {
                throw ValidationException::withMessages([
                    'berkas' => 'Seluruh berkas pengajuan wajib ditandai Lengkap sebelum menyetujui pengajuan.',
                ]);
            }
        }

        $transition = $this->workflow->approve($existing->status, $existing->approvalChain);
        $now = new DateTimeImmutable;
        $actorName = $this->actorName($user);
        $stageName = $this->submissions->stageNameFor($summary, $stageId);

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
            files: $existing->files,
            gateChecks: $existing->gateChecks,
            history: [
                ...$existing->history,
                new SubmissionHistoryEntry(
                    cycle: $existing->cycle,
                    actorName: $actorName,
                    stepLabel: 'Koordinator TA',
                    action: "Pengajuan {$stageName} disetujui Koordinator TA",
                    tone: 'success',
                    occurredAt: $now,
                    note: 'Semua berkas ditandai lengkap.',
                ),
            ],
        );

        $this->store->save($updated);
        $this->store->appendCoordinatorDecision($this->decisionRecord(
            $user, $summary, $updated, $stageName, $now, true, null, $fileMarks, $reviewFiles, [],
        ));

        $this->notify($summary, $stageName, $updated, approved: true, note: null);

        return $updated;
    }

    /**
     * Tolak (kembalikan) pengajuan dengan catatan wajib untuk mahasiswa.
     *
     * @param  array<string, string>  $fileMarks
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     * @throws ValidationException
     * @throws RuleViolationException
     */
    public function reject(User $user, int $groupId, int $stageId, ?string $note, array $fileMarks): AssessmentSubmissionRecord
    {
        $summary = $this->authorizeGroup($user, $groupId);
        $existing = $this->pendingRecord($groupId, $stageId);
        $reviewFiles = $this->submissions->supervisorReviewFiles($summary, $stageId, $existing);

        $incompleteLabels = [];
        foreach ($reviewFiles as $file) {
            if (($fileMarks[$file->key] ?? null) === self::MARK_INCOMPLETE) {
                $incompleteLabels[] = $file->label;
            }
        }

        if ($incompleteLabels === []) {
            throw ValidationException::withMessages([
                'berkas' => 'Tandai minimal satu berkas sebagai Tidak lengkap sebelum mengembalikan pengajuan.',
            ]);
        }

        // Catatan wajib & transisi status lewat SubmissionWorkflow::reject (langkah Koordinator TA).
        $updated = $this->submissions->reject($groupId, $stageId, $this->actorName($user), $note);
        $stageName = $this->submissions->stageNameFor($summary, $stageId);

        $this->store->appendCoordinatorDecision($this->decisionRecord(
            $user, $summary, $updated, $stageName, $updated->rejectedAt ?? new DateTimeImmutable,
            false, $updated->rejectionNote, $fileMarks, $reviewFiles, $incompleteLabels,
        ));

        $this->notify($summary, $stageName, $updated, approved: false, note: $updated->rejectionNote);

        return $updated;
    }

    /**
     * Menyiapkan pengajuan contoh berstatus PendingCoordinator untuk pratinjau lokal (?simulasi=antrean|detail).
     *
     * @return list<CoordinatorQueueItem>
     */
    public function ensureDemoQueue(User $user): array
    {
        if (! app()->environment(['local', 'testing'])) {
            return [];
        }

        $seeded = [];
        foreach (self::DEMO_GROUP_CANDIDATES as $groupId) {
            if (count($seeded) >= self::DEMO_QUEUE_SIZE) {
                break;
            }

            try {
                $summary = $this->authorizeGroup($user, $groupId);
            } catch (Throwable) {
                continue;
            }

            if (! $summary->supervisorsPublished || $summary->currentTitle === null) {
                continue;
            }

            $stage = $this->submissions->activeStageForGroup($summary);
            $existing = $this->store->find($groupId, $stage->id);
            $record = $existing !== null && $existing->status === SubmissionStatus::PendingCoordinator
                ? $existing
                : $this->store->save($this->demoRecord($summary, $stage->id, $stage->name, $stage->approvalChain));

            $seeded[] = $this->buildItem($summary, $record);
        }

        return $seeded;
    }

    public function tabFor(string $stageName, int $stageId): string
    {
        $name = strtolower(trim($stageName));

        return match (true) {
            str_contains($name, 'proposal') => 'sempro',
            str_contains($name, 'hasil') => 'semhas',
            str_contains($name, 'ta-ii'), str_contains($name, 'ta ii') => 'ta2',
            str_contains($name, 'ta-i'), str_contains($name, 'ta i') => 'ta1',
            $stageId === SampleData::STAGE_SIDANG => 'ta2',
            default => 'sempro',
        };
    }

    /**
     * @throws RuleViolationException
     */
    private function pendingRecord(int $groupId, int $stageId): AssessmentSubmissionRecord
    {
        $existing = $this->store->find($groupId, $stageId);
        if ($existing === null || $existing->status !== SubmissionStatus::PendingCoordinator) {
            throw RuleViolationException::because([
                new Reason('submission_not_pending_coordinator', 'Pengajuan kelompok ini tidak sedang menunggu approval Koordinator TA.'),
            ]);
        }

        return $existing;
    }

    private function buildItem(GroupSummary $summary, AssessmentSubmissionRecord $record): CoordinatorQueueItem
    {
        $detail = $this->submissions->reviewItemFor($summary, $record);

        $supervisorApprovedAt = null;
        foreach ($record->history as $entry) {
            if ($entry->cycle === $record->cycle && $entry->stepLabel === 'Dosen Pembimbing' && $entry->tone === 'success') {
                $supervisorApprovedAt = $entry->occurredAt;
            }
        }

        return new CoordinatorQueueItem(
            detail: $detail,
            tab: $this->tabFor($detail->stageName, $record->stageId),
            supervisorApprovedAt: $supervisorApprovedAt,
        );
    }

    private function actorName(User $user): string
    {
        $name = trim((string) $user->name);

        return $name !== '' ? $name : SampleData::userName((int) $user->id);
    }

    /**
     * @param  array<string, string>  $fileMarks
     * @param  list<SupervisorReviewFileRow>  $files
     * @param  list<string>  $incompleteLabels
     */
    private function decisionRecord(
        User $user,
        GroupSummary $summary,
        AssessmentSubmissionRecord $record,
        string $stageName,
        DateTimeImmutable $at,
        bool $approved,
        ?string $note,
        array $fileMarks,
        array $files,
        array $incompleteLabels,
    ): SupervisorDecisionRecord {
        return new SupervisorDecisionRecord(
            id: "koor-{$record->id}-c{$record->cycle}-".substr(md5((string) microtime(true)), 0, 6),
            submissionId: $record->id,
            cycle: $record->cycle,
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            title: $summary->currentTitle ?? 'Judul Tugas Akhir',
            memberNames: array_values(array_map(static fn ($m): string => $m->name, $summary->members)),
            stageId: $record->stageId,
            stageName: $stageName,
            decidedByUserId: (int) $user->id,
            decidedByName: $this->actorName($user),
            decidedAt: $at,
            approved: $approved,
            note: $note,
            fileMarks: $fileMarks,
            files: $files,
            rejectedFileLabels: $incompleteLabels,
        );
    }

    /**
     * @param  list<ApprovalStep>  $chain
     */
    private function demoRecord(GroupSummary $summary, int $stageId, string $stageName, array $chain): AssessmentSubmissionRecord
    {
        $submitter = $summary->members[0] ?? null;
        $submittedBy = $submitter?->studentId ?? SampleData::M1;
        $submittedByName = $submitter?->name ?? SampleData::userName(SampleData::M1);
        $supervisorName = $this->submissions->lecturerNameByRole($summary, GroupRole::PrimarySupervisor) ?? 'Dosen Pembimbing';
        $submittedAt = new DateTimeImmutable('-2 days');
        $approvedAt = new DateTimeImmutable('-1 day');

        $files = [];
        foreach ($this->submissions->supervisorReviewFiles($summary, $stageId) as $idx => $row) {
            $fileId = $row->fileId ?? (9600 + $idx);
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
                uploadedAt: $submittedAt,
            );
        }

        return new AssessmentSubmissionRecord(
            id: $this->store->nextSubmissionId(),
            groupId: $summary->id,
            stageId: $stageId,
            attemptNo: 1,
            cycle: 1,
            status: SubmissionStatus::PendingCoordinator,
            approvalChain: $chain !== [] ? $chain : ApprovalStep::defaultChain(),
            submittedBy: $submittedBy,
            submittedByName: $submittedByName,
            submittedAt: $submittedAt,
            files: $files,
            history: [
                new SubmissionHistoryEntry(1, $submittedByName, 'Mahasiswa', "Mengirim pengajuan {$stageName}", 'info', $submittedAt, 'Berkas siap untuk diajukan.'),
                new SubmissionHistoryEntry(1, 'Sistem (Gate Otomatis)', 'Gate Kelayakan', 'Lolos Gate Otomatis · Masuk antrean Dosen Pembimbing', 'success', $submittedAt),
                new SubmissionHistoryEntry(1, $supervisorName, 'Dosen Pembimbing', 'Disetujui Layak/Siap Maju · Diteruskan ke Koordinator TA', 'success', $approvedAt, 'Semua berkas ditandai disetujui.'),
            ],
        );
    }

    private function notify(GroupSummary $group, string $stageName, AssessmentSubmissionRecord $record, bool $approved, ?string $note): void
    {
        try {
            $this->notifications->notifyGroup(
                $group->id,
                [GroupRole::Member, GroupRole::PrimarySupervisor],
                $approved
                    ? new NotificationData(
                        type: 'm2.submission.approved',
                        title: "Pengajuan {$stageName} disetujui · {$group->officialCode}",
                        body: "Koordinator TA telah menyetujui pengajuan {$stageName}. Kelompok menunggu penjadwalan.",
                        routeName: 'm2.submissions.index',
                        routeParams: [],
                        dedupeKey: "m2-sub-koor-ok-{$record->id}-c{$record->cycle}",
                    )
                    : new NotificationData(
                        type: 'm2.submission.rejected_coordinator',
                        title: "Pengajuan {$stageName} dikembalikan Koordinator TA · {$group->officialCode}",
                        body: 'Catatan Koordinator TA: '.($note ?? 'Perbaiki berkas pengajuan lalu ajukan ulang.'),
                        routeName: 'm2.submissions.index',
                        routeParams: [],
                        dedupeKey: "m2-sub-koor-no-{$record->id}-c{$record->cycle}",
                    ),
            );
        } catch (Throwable) {
            // Kegagalan notifikasi tidak membatalkan keputusan yang telah disimpan.
        }
    }
}
