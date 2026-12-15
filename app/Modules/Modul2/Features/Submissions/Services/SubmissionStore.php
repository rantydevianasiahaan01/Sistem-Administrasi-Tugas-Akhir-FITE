<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Readiness\MemberReadiness;
use App\Contracts\Modul1\Readiness\ReadinessCheck;
use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\GateCheckItem;
use App\Modules\Modul2\Features\Submissions\Data\GateCheckResult;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionFileRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Data\SupervisorDecisionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SupervisorReviewFileRow;
use DateTimeImmutable;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Penyimpanan sementara pengajuan seminar/sidang & riwayat keputusan pembimbing
 * menggunakan serialisasi JSON / array primitif murni (bebas __PHP_Incomplete_Class pada Laravel 13).
 * Pada lingkungan local memakai file cache agar lintas login Mahasiswa ↔ Dosen tetap terbaca,
 * sedangkan pada testing memakai sesi/memori terisolasi per pengujian.
 */
#[Singleton]
final class SubmissionStore
{
    private const KEY_RECORDS = 'modul2.submissions.records.v2';

    private const KEY_GATE_LOGS = 'modul2.submissions.gate_logs.v2';

    private const KEY_ACTIVE_STAGE = 'modul2.submissions.active_stage.v2';

    private const KEY_SUPERVISOR_DECISIONS = 'modul2.submissions.supervisor_decisions.v2';

    private const KEY_COORDINATOR_DECISIONS = 'modul2.submissions.coordinator_decisions.v2';

    private const KEY_EXAM_FILE_PREVIEWS = 'modul2.submissions.exam_previews.v2';

    private const KEY_EXAM_PREVIEW_AUDIT_LOGS = 'modul2.submissions.exam_preview_audit.v2';

    private const KEY_NEXT_ID = 'modul2.submissions.next_id.v2';

    /** Kunci lama berbasis serialisasi objek PHP yang dibersihkan otomatis bila masih tersisa. */
    private const LEGACY_KEYS = [
        'modul2.submissions.records',
        'modul2.submissions.gate_logs',
        'modul2.submissions.active_stage',
        'modul2.submissions.supervisor_decisions',
        'modul2.submissions.next_id',
    ];

    /** @var array<string, AssessmentSubmissionRecord> */
    private array $memoryRecords = [];

    /** @var array<string, list<SubmissionHistoryEntry>> */
    private array $memoryGateLogs = [];

    /** @var array<int, int> */
    private array $memoryActiveStage = [];

    /** @var list<SupervisorDecisionRecord> */
    private array $memorySupervisorDecisions = [];

    /** @var list<SupervisorDecisionRecord> */
    private array $memoryCoordinatorDecisions = [];

    /** @var array<string, list<string>> */
    private array $memoryExamFilePreviews = [];

    /** @var list<array<string, mixed>> */
    private array $memoryExamPreviewAuditLogs = [];

    private int $memoryNextId = 1001;

    public function find(int $groupId, int $stageId): ?AssessmentSubmissionRecord
    {
        $records = $this->readRecords();
        $cached = $records[$this->key($groupId, $stageId)] ?? null;

        // Temuan demo 41: database adalah sumber kebenaran. Bila cache kosong, pakai baris database;
        // bila database sudah menyetujui/menjadwalkan sedangkan cache tertinggal, status database yang dipakai.
        $mirror = app(SubmissionDatabaseMirror::class);
        $retake = $mirror->retakeAttempt($groupId, $stageId);
        if ($retake !== null && $cached !== null && $cached->attemptNo <= $retake) {
            $cached = null; // percobaan itu harus diulang, jadi tidak lagi menahan pengajuan baru (DEF-BB-008)
        }

        $stored = $mirror->recordFromDatabase($groupId, $stageId);
        if ($stored === null) {
            return $cached;
        }
        if ($cached === null) {
            return $stored;
        }
        if ($stored->status === SubmissionStatus::Approved && $cached->status !== SubmissionStatus::Approved) {
            return new AssessmentSubmissionRecord(
                id: $cached->id, groupId: $cached->groupId, stageId: $cached->stageId, attemptNo: $cached->attemptNo,
                cycle: $cached->cycle, status: SubmissionStatus::Approved, approvalChain: $cached->approvalChain,
                submittedBy: $cached->submittedBy, submittedByName: $cached->submittedByName, submittedAt: $cached->submittedAt,
                note: $cached->note, files: $cached->files, gateChecks: $cached->gateChecks, history: $cached->history,
            );
        }

        return $cached;
    }

    /**
     * @return list<AssessmentSubmissionRecord>
     */
    public function all(): array
    {
        $records = $this->readRecords();
        // 13 Des 2026: basis data adalah sumber kebenaran (temuan demo 41). Pengajuan yang hanya ada di database
        // (mis. cache dibersihkan) tetap ikut, supaya antrean Koordinator dan lencana Persetujuan tidak kosong.
        foreach (app(SubmissionDatabaseMirror::class)->keysFromDatabase() as [$groupId, $stageId]) {
            $found = $this->find($groupId, $stageId);
            if ($found !== null) {
                $records[$this->key($groupId, $stageId)] = $found;
            }
        }

        return array_values($records);
    }

    public function save(AssessmentSubmissionRecord $record): AssessmentSubmissionRecord
    {
        $records = $this->readRecords();
        $records[$this->key($record->groupId, $record->stageId)] = $record;
        $this->writeRecords($records);
        app(SubmissionDatabaseMirror::class)->sync($record);

        return $record;
    }

    public function remove(int $groupId, int $stageId): void
    {
        $records = $this->readRecords();
        unset($records[$this->key($groupId, $stageId)]);
        $this->writeRecords($records);
    }

    public function nextSubmissionId(): int
    {
        if ($this->useFileCache()) {
            $raw = $this->cacheGet(self::KEY_NEXT_ID, 1001);
            $next = is_numeric($raw) ? (int) $raw : 1001;
            $this->cachePut(self::KEY_NEXT_ID, $next + 1);

            return $next;
        }

        if ($this->hasSession()) {
            $raw = session()->get(self::KEY_NEXT_ID, 1001);
            $next = is_numeric($raw) ? (int) $raw : 1001;
            session()->put(self::KEY_NEXT_ID, $next + 1);

            return $next;
        }

        return $this->memoryNextId++;
    }

    public function appendGateAttemptLog(int $groupId, int $stageId, SubmissionHistoryEntry $entry): void
    {
        $logs = $this->readGateLogs();
        $key = $this->key($groupId, $stageId);
        $logs[$key] = [...($logs[$key] ?? []), $entry];
        $this->writeGateLogs($logs);
    }

    /**
     * @return list<SubmissionHistoryEntry>
     */
    public function gateAttemptLogs(int $groupId, int $stageId): array
    {
        $logs = $this->readGateLogs();

        return $logs[$this->key($groupId, $stageId)] ?? [];
    }

    public function appendSupervisorDecision(SupervisorDecisionRecord $decision): void
    {
        $decisions = $this->readSupervisorDecisions();
        array_unshift($decisions, $decision);
        $this->writeSupervisorDecisions($decisions);
    }

    /**
     * @return list<SupervisorDecisionRecord>
     */
    public function supervisorDecisionsFor(int $lecturerId, int $stageId): array
    {
        $filtered = array_values(array_filter(
            $this->readSupervisorDecisions(),
            static fn (SupervisorDecisionRecord $d): bool => $d->decidedByUserId === $lecturerId && $d->stageId === $stageId,
        ));

        usort(
            $filtered,
            static fn (SupervisorDecisionRecord $a, SupervisorDecisionRecord $b): int => $b->decidedAt <=> $a->decidedAt,
        );

        return $filtered;
    }

    public function findSupervisorDecision(string $decisionId, int $lecturerId): ?SupervisorDecisionRecord
    {
        foreach ($this->readSupervisorDecisions() as $decision) {
            if ($decision->id === $decisionId && $decision->decidedByUserId === $lecturerId) {
                return $decision;
            }
        }

        return null;
    }

    /**
     * Mencatat keputusan approval akhir Koordinator TA (bentuk rekaman sama dengan keputusan pembimbing).
     */
    public function appendCoordinatorDecision(SupervisorDecisionRecord $decision): void
    {
        $decisions = $this->readCoordinatorDecisions();
        array_unshift($decisions, $decision);
        $this->writeCoordinatorDecisions($decisions);
    }

    /**
     * Riwayat keputusan Koordinator TA, terbaru lebih dulu.
     *
     * @return list<SupervisorDecisionRecord>
     */
    public function coordinatorDecisionsFor(int $coordinatorId): array
    {
        $filtered = array_values(array_filter(
            $this->readCoordinatorDecisions(),
            static fn (SupervisorDecisionRecord $d): bool => $d->decidedByUserId === $coordinatorId,
        ));

        usort(
            $filtered,
            static fn (SupervisorDecisionRecord $a, SupervisorDecisionRecord $b): int => $b->decidedAt <=> $a->decidedAt,
        );

        return $filtered;
    }

    public function findCoordinatorDecision(string $decisionId, int $coordinatorId): ?SupervisorDecisionRecord
    {
        foreach ($this->readCoordinatorDecisions() as $decision) {
            if ($decision->id === $decisionId && $decision->decidedByUserId === $coordinatorId) {
                return $decision;
            }
        }

        return null;
    }

    public function setActiveStageOverride(int $groupId, int $stageId): void
    {
        $map = $this->readActiveStageMap();
        $map[$groupId] = $stageId;
        $this->writeActiveStageMap($map);
    }

    public function activeStageOverride(int $groupId): ?int
    {
        $map = $this->readActiveStageMap();

        return $map[$groupId] ?? null;
    }

    /**
     * Menandai satu berkas sidang telah dipratinjau oleh dosen tertentu pada Ruang Ujian (F08.1).
     */
    public function markExamFilePreviewed(int $groupId, int $stageId, int $userId, string $fileKey): void
    {
        $map = $this->readExamFilePreviews();
        $scope = "{$groupId}:{$stageId}:{$userId}";
        $existing = $map[$scope] ?? [];

        if (! in_array($fileKey, $existing, true)) {
            $existing[] = $fileKey;
            $map[$scope] = array_values($existing);
            $this->writeExamFilePreviews($map);
        }
    }

    /**
     * Daftar kunci berkas sidang yang sudah dipratinjau dosen pada kelompok & tahap tertentu.
     *
     * @return list<string>
     */
    public function previewedExamFileKeys(int $groupId, int $stageId, int $userId): array
    {
        $map = $this->readExamFilePreviews();

        return $map["{$groupId}:{$stageId}:{$userId}"] ?? [];
    }

    public function resetExamFilePreviews(int $groupId, int $stageId, int $userId): void
    {
        $map = $this->readExamFilePreviews();
        unset($map["{$groupId}:{$stageId}:{$userId}"]);
        $this->writeExamFilePreviews($map);
    }

    /**
     * Mencatat aksi pratinjau berkas sidang oleh pembimbing/penguji ke log audit trail.
     *
     * @param  array<string, scalar|null>  $entry
     */
    public function appendExamPreviewAuditLog(array $entry): void
    {
        $logs = $this->readExamPreviewAuditLogs();
        array_unshift($logs, $entry);
        $this->writeExamPreviewAuditLogs($logs);
    }

    /**
     * Mengambil catatan audit trail pratinjau berkas sidang untuk kelompok (dan opsional tahap) tertentu.
     *
     * @return list<array<string, mixed>>
     */
    public function examPreviewAuditLogs(int $groupId, ?int $stageId = null): array
    {
        return array_values(array_filter(
            $this->readExamPreviewAuditLogs(),
            static fn (array $row): bool => (int) ($row['groupId'] ?? 0) === $groupId
                && ($stageId === null || (int) ($row['stageId'] ?? 0) === $stageId),
        ));
    }

    public function clear(): void
    {
        $this->memoryRecords = [];
        $this->memoryGateLogs = [];
        $this->memoryActiveStage = [];
        $this->memorySupervisorDecisions = [];
        $this->memoryCoordinatorDecisions = [];
        $this->memoryExamFilePreviews = [];
        $this->memoryExamPreviewAuditLogs = [];
        $this->memoryNextId = 1001;

        $allKeys = [
            self::KEY_RECORDS,
            self::KEY_GATE_LOGS,
            self::KEY_ACTIVE_STAGE,
            self::KEY_SUPERVISOR_DECISIONS,
            self::KEY_COORDINATOR_DECISIONS,
            self::KEY_EXAM_FILE_PREVIEWS,
            self::KEY_EXAM_PREVIEW_AUDIT_LOGS,
            self::KEY_NEXT_ID,
            ...self::LEGACY_KEYS,
        ];

        if ($this->useFileCache()) {
            foreach ($allKeys as $key) {
                try {
                    Cache::store('file')->forget($key);
                } catch (Throwable) {
                    // Abaikan bila cache file tidak dapat diakses.
                }
            }
        }

        if ($this->hasSession()) {
            session()->forget($allKeys);
        }
    }

    private function key(int $groupId, int $stageId): string
    {
        return "{$groupId}:{$stageId}";
    }

    private function useFileCache(): bool
    {
        return app()->environment('local');
    }

    private function hasSession(): bool
    {
        return app()->bound('session.store') && request()->hasSession();
    }

    private function cacheGet(string $key, mixed $default): mixed
    {
        try {
            return Cache::store('file')->get($key, $default);
        } catch (Throwable) {
            return $default;
        }
    }

    private function cachePut(string $key, mixed $value): void
    {
        try {
            Cache::store('file')->forever($key, $value);
        } catch (Throwable) {
            // Fallback ke memori bila direktori cache belum dapat ditulis.
        }
    }

    /**
     * Membaca JSON dari file cache atau sesi secara aman (mengabaikan & membersihkan entri objek lama).
     *
     * @return array<array-key, mixed>
     */
    private function readJsonPayload(string $key): array
    {
        if ($this->useFileCache()) {
            $raw = $this->cacheGet($key, null);
            if (! is_string($raw)) {
                if ($raw !== null) {
                    $this->cachePut($key, '[]');
                }

                return [];
            }
        } elseif ($this->hasSession()) {
            $raw = session()->get($key);
            if (! is_string($raw)) {
                if ($raw !== null) {
                    session()->forget($key);
                }

                return [];
            }
        } else {
            return [];
        }

        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    private function writeJsonPayload(string $key, array $payload): void
    {
        try {
            $encoded = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (Throwable) {
            return;
        }

        if ($this->useFileCache()) {
            $this->cachePut($key, $encoded);

            return;
        }

        if ($this->hasSession()) {
            session()->put($key, $encoded);
        }
    }

    /**
     * @return array<int, int>
     */
    private function readActiveStageMap(): array
    {
        if (! $this->useFileCache() && ! $this->hasSession()) {
            return $this->memoryActiveStage;
        }

        $decoded = $this->readJsonPayload(self::KEY_ACTIVE_STAGE);
        $map = [];
        foreach ($decoded as $groupId => $stageId) {
            if (is_numeric($groupId) && is_numeric($stageId)) {
                $map[(int) $groupId] = (int) $stageId;
            }
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $map
     */
    private function writeActiveStageMap(array $map): void
    {
        $this->memoryActiveStage = $map;

        if ($this->useFileCache() || $this->hasSession()) {
            $this->writeJsonPayload(self::KEY_ACTIVE_STAGE, $map);
        }
    }

    /**
     * @return array<string, AssessmentSubmissionRecord>
     */
    private function readRecords(): array
    {
        if (! $this->useFileCache() && ! $this->hasSession()) {
            return $this->memoryRecords;
        }

        $decoded = $this->readJsonPayload(self::KEY_RECORDS);
        $records = [];
        foreach ($decoded as $k => $row) {
            if (! is_string($k) || ! is_array($row)) {
                continue;
            }

            $hydrated = $this->hydrateRecord($row);
            if ($hydrated !== null) {
                $records[$k] = $hydrated;
            }
        }

        return $records;
    }

    /**
     * @param  array<string, AssessmentSubmissionRecord>  $records
     */
    private function writeRecords(array $records): void
    {
        $this->memoryRecords = $records;

        if (! $this->useFileCache() && ! $this->hasSession()) {
            return;
        }

        $serialized = [];
        foreach ($records as $k => $record) {
            if ($record instanceof AssessmentSubmissionRecord) {
                $serialized[$k] = $this->serializeRecord($record);
            }
        }

        $this->writeJsonPayload(self::KEY_RECORDS, $serialized);
    }

    /**
     * @return array<string, list<SubmissionHistoryEntry>>
     */
    private function readGateLogs(): array
    {
        if (! $this->useFileCache() && ! $this->hasSession()) {
            return $this->memoryGateLogs;
        }

        $decoded = $this->readJsonPayload(self::KEY_GATE_LOGS);
        $logs = [];
        foreach ($decoded as $k => $entries) {
            if (! is_string($k) || ! is_array($entries)) {
                continue;
            }

            $list = [];
            foreach ($entries as $entry) {
                if (is_array($entry)) {
                    $hydrated = $this->hydrateHistoryEntry($entry);
                    if ($hydrated !== null) {
                        $list[] = $hydrated;
                    }
                }
            }
            $logs[$k] = $list;
        }

        return $logs;
    }

    /**
     * @param  array<string, list<SubmissionHistoryEntry>>  $logs
     */
    private function writeGateLogs(array $logs): void
    {
        $this->memoryGateLogs = $logs;

        if (! $this->useFileCache() && ! $this->hasSession()) {
            return;
        }

        $serialized = [];
        foreach ($logs as $k => $entries) {
            $serialized[$k] = array_values(array_map(
                fn (SubmissionHistoryEntry $e): array => $this->serializeHistoryEntry($e),
                $entries,
            ));
        }

        $this->writeJsonPayload(self::KEY_GATE_LOGS, $serialized);
    }

    /**
     * @return list<SupervisorDecisionRecord>
     */
    private function readSupervisorDecisions(): array
    {
        if (! $this->useFileCache() && ! $this->hasSession()) {
            return $this->memorySupervisorDecisions;
        }

        $decoded = $this->readJsonPayload(self::KEY_SUPERVISOR_DECISIONS);
        $decisions = [];
        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }

            $hydrated = $this->hydrateDecision($row);
            if ($hydrated !== null) {
                $decisions[] = $hydrated;
            }
        }

        return $decisions;
    }

    /**
     * @param  list<SupervisorDecisionRecord>  $decisions
     */
    private function writeSupervisorDecisions(array $decisions): void
    {
        $this->memorySupervisorDecisions = $decisions;

        if (! $this->useFileCache() && ! $this->hasSession()) {
            return;
        }

        $serialized = array_values(array_map(
            fn (SupervisorDecisionRecord $d): array => $this->serializeDecision($d),
            $decisions,
        ));

        $this->writeJsonPayload(self::KEY_SUPERVISOR_DECISIONS, $serialized);
    }

    /**
     * @return list<SupervisorDecisionRecord>
     */
    private function readCoordinatorDecisions(): array
    {
        if (! $this->useFileCache() && ! $this->hasSession()) {
            return $this->memoryCoordinatorDecisions;
        }

        $decisions = [];
        foreach ($this->readJsonPayload(self::KEY_COORDINATOR_DECISIONS) as $row) {
            $hydrated = is_array($row) ? $this->hydrateDecision($row) : null;
            if ($hydrated !== null) {
                $decisions[] = $hydrated;
            }
        }

        return $decisions;
    }

    /**
     * @param  list<SupervisorDecisionRecord>  $decisions
     */
    private function writeCoordinatorDecisions(array $decisions): void
    {
        $this->memoryCoordinatorDecisions = $decisions;

        if (! $this->useFileCache() && ! $this->hasSession()) {
            return;
        }

        $this->writeJsonPayload(self::KEY_COORDINATOR_DECISIONS, array_values(array_map(
            fn (SupervisorDecisionRecord $d): array => $this->serializeDecision($d),
            $decisions,
        )));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeRecord(AssessmentSubmissionRecord $r): array
    {
        return [
            'id' => $r->id,
            'groupId' => $r->groupId,
            'stageId' => $r->stageId,
            'attemptNo' => $r->attemptNo,
            'cycle' => $r->cycle,
            'status' => $r->status->value,
            'approvalChain' => array_values(array_map(
                static fn (ApprovalStep $step): string => $step->value,
                $r->approvalChain,
            )),
            'submittedBy' => $r->submittedBy,
            'submittedByName' => $r->submittedByName,
            'submittedAt' => $r->submittedAt->format(DATE_ATOM),
            'note' => $r->note,
            'rejectedBy' => $r->rejectedBy,
            'rejectedStep' => $r->rejectedStep?->value,
            'rejectedAt' => $r->rejectedAt?->format(DATE_ATOM),
            'rejectionNote' => $r->rejectionNote,
            'files' => array_values(array_map(
                static fn (SubmissionFileRecord $f): array => [
                    'id' => $f->id,
                    'cycle' => $f->cycle,
                    'fileId' => $f->fileId,
                    'label' => $f->label,
                    'originalName' => $f->originalName,
                    'storedName' => $f->storedName,
                    'sizeBytes' => $f->sizeBytes,
                    'checksumSha256' => $f->checksumSha256,
                    'uploadedBy' => $f->uploadedBy,
                    'uploadedByName' => $f->uploadedByName,
                    'uploadedAt' => $f->uploadedAt->format(DATE_ATOM),
                ],
                $r->files,
            )),
            'gateChecks' => array_values(array_map(
                fn (GateCheckResult $g): array => $this->serializeGateCheck($g),
                $r->gateChecks,
            )),
            'history' => array_values(array_map(
                fn (SubmissionHistoryEntry $h): array => $this->serializeHistoryEntry($h),
                $r->history,
            )),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hydrateRecord(array $data): ?AssessmentSubmissionRecord
    {
        try {
            $status = SubmissionStatus::tryFrom((string) ($data['status'] ?? ''));
            if ($status === null) {
                return null;
            }

            $chain = [];
            foreach ((array) ($data['approvalChain'] ?? []) as $stepVal) {
                $step = ApprovalStep::tryFrom((string) $stepVal);
                if ($step !== null) {
                    $chain[] = $step;
                }
            }
            if ($chain === []) {
                $chain = ApprovalStep::defaultChain();
            }

            $files = [];
            foreach ((array) ($data['files'] ?? []) as $f) {
                if (! is_array($f)) {
                    continue;
                }
                $files[] = new SubmissionFileRecord(
                    id: (int) ($f['id'] ?? 0),
                    cycle: (int) ($f['cycle'] ?? 1),
                    fileId: (int) ($f['fileId'] ?? 0),
                    label: (string) ($f['label'] ?? ''),
                    originalName: (string) ($f['originalName'] ?? ''),
                    storedName: (string) ($f['storedName'] ?? ''),
                    sizeBytes: (int) ($f['sizeBytes'] ?? 0),
                    checksumSha256: (string) ($f['checksumSha256'] ?? ''),
                    uploadedBy: (int) ($f['uploadedBy'] ?? 0),
                    uploadedByName: (string) ($f['uploadedByName'] ?? ''),
                    uploadedAt: $this->parseDate($f['uploadedAt'] ?? null),
                );
            }

            $gateChecks = [];
            foreach ((array) ($data['gateChecks'] ?? []) as $g) {
                if (is_array($g)) {
                    $hydratedGate = $this->hydrateGateCheck($g);
                    if ($hydratedGate !== null) {
                        $gateChecks[] = $hydratedGate;
                    }
                }
            }

            $history = [];
            foreach ((array) ($data['history'] ?? []) as $h) {
                if (is_array($h)) {
                    $hydratedHistory = $this->hydrateHistoryEntry($h);
                    if ($hydratedHistory !== null) {
                        $history[] = $hydratedHistory;
                    }
                }
            }

            $rejectedStepVal = isset($data['rejectedStep']) && is_string($data['rejectedStep'])
                ? ApprovalStep::tryFrom($data['rejectedStep'])
                : null;

            return new AssessmentSubmissionRecord(
                id: (int) ($data['id'] ?? 0),
                groupId: (int) ($data['groupId'] ?? 0),
                stageId: (int) ($data['stageId'] ?? 0),
                attemptNo: (int) ($data['attemptNo'] ?? 1),
                cycle: (int) ($data['cycle'] ?? 1),
                status: $status,
                approvalChain: $chain,
                submittedBy: (int) ($data['submittedBy'] ?? 0),
                submittedByName: (string) ($data['submittedByName'] ?? ''),
                submittedAt: $this->parseDate($data['submittedAt'] ?? null),
                note: isset($data['note']) && is_string($data['note']) ? $data['note'] : null,
                rejectedBy: isset($data['rejectedBy']) && is_string($data['rejectedBy']) ? $data['rejectedBy'] : null,
                rejectedStep: $rejectedStepVal,
                rejectedAt: isset($data['rejectedAt']) && is_string($data['rejectedAt'])
                    ? $this->parseDate($data['rejectedAt'])
                    : null,
                rejectionNote: isset($data['rejectionNote']) && is_string($data['rejectionNote'])
                    ? $data['rejectionNote']
                    : null,
                files: $files,
                gateChecks: $gateChecks,
                history: $history,
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeGateCheck(GateCheckResult $g): array
    {
        return [
            'cycle' => $g->cycle,
            'documentsComplete' => $g->documentsComplete,
            'similarityPassed' => $g->similarityPassed,
            'guidanceSufficient' => $g->guidanceSufficient,
            'passed' => $g->passed,
            'serviceAvailable' => $g->serviceAvailable,
            'items' => array_values(array_map(
                static fn (GateCheckItem $item): array => [
                    'code' => $item->code,
                    'label' => $item->label,
                    'passed' => $item->passed,
                    'detail' => $item->detail,
                ],
                $g->items,
            )),
            'missingRequirements' => array_values(array_map(
                static fn (Reason $r): array => [
                    'code' => $r->code,
                    'message' => $r->message,
                ],
                $g->missingRequirements,
            )),
            'members' => array_values(array_map(
                static fn (MemberReadiness $m): array => [
                    'studentId' => $m->studentId,
                    'name' => $m->name,
                    'ready' => $m->ready,
                    'checks' => array_values(array_map(
                        static fn (ReadinessCheck $c): array => [
                            'code' => $c->code,
                            'label' => $c->label,
                            'passed' => $c->passed,
                            'detail' => $c->detail,
                            'evidenceFileIds' => array_values(array_map('intval', $c->evidenceFileIds)),
                        ],
                        $m->checks,
                    )),
                ],
                $g->members,
            )),
            'checkedAt' => $g->checkedAt->format(DATE_ATOM),
            'errorMessage' => $g->errorMessage,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hydrateGateCheck(array $data): ?GateCheckResult
    {
        try {
            $items = [];
            foreach ((array) ($data['items'] ?? []) as $i) {
                if (is_array($i)) {
                    $items[] = new GateCheckItem(
                        code: (string) ($i['code'] ?? ''),
                        label: (string) ($i['label'] ?? ''),
                        passed: (bool) ($i['passed'] ?? false),
                        detail: (string) ($i['detail'] ?? ''),
                    );
                }
            }

            $missing = [];
            foreach ((array) ($data['missingRequirements'] ?? []) as $m) {
                if (is_array($m)) {
                    $missing[] = new Reason(
                        code: (string) ($m['code'] ?? ''),
                        message: (string) ($m['message'] ?? ''),
                    );
                }
            }

            $members = [];
            foreach ((array) ($data['members'] ?? []) as $mem) {
                if (! is_array($mem)) {
                    continue;
                }
                $checks = [];
                foreach ((array) ($mem['checks'] ?? []) as $chk) {
                    if (is_array($chk)) {
                        $checks[] = new ReadinessCheck(
                            code: (string) ($chk['code'] ?? ''),
                            label: (string) ($chk['label'] ?? ''),
                            passed: (bool) ($chk['passed'] ?? false),
                            detail: isset($chk['detail']) && is_string($chk['detail']) ? $chk['detail'] : null,
                            evidenceFileIds: array_values(array_map('intval', (array) ($chk['evidenceFileIds'] ?? []))),
                        );
                    }
                }
                $members[] = new MemberReadiness(
                    studentId: (int) ($mem['studentId'] ?? 0),
                    name: (string) ($mem['name'] ?? ''),
                    ready: (bool) ($mem['ready'] ?? false),
                    checks: $checks,
                );
            }

            return new GateCheckResult(
                cycle: (int) ($data['cycle'] ?? 1),
                documentsComplete: (bool) ($data['documentsComplete'] ?? false),
                similarityPassed: (bool) ($data['similarityPassed'] ?? false),
                guidanceSufficient: (bool) ($data['guidanceSufficient'] ?? false),
                passed: (bool) ($data['passed'] ?? false),
                serviceAvailable: (bool) ($data['serviceAvailable'] ?? true),
                items: $items,
                missingRequirements: $missing,
                members: $members,
                checkedAt: $this->parseDate($data['checkedAt'] ?? null),
                errorMessage: isset($data['errorMessage']) && is_string($data['errorMessage'])
                    ? $data['errorMessage']
                    : null,
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeHistoryEntry(SubmissionHistoryEntry $h): array
    {
        return [
            'cycle' => $h->cycle,
            'actorName' => $h->actorName,
            'stepLabel' => $h->stepLabel,
            'action' => $h->action,
            'tone' => $h->tone,
            'occurredAt' => $h->occurredAt->format(DATE_ATOM),
            'note' => $h->note,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hydrateHistoryEntry(array $data): ?SubmissionHistoryEntry
    {
        try {
            $rawTone = (string) ($data['tone'] ?? 'neutral');
            $tone = in_array($rawTone, ['success', 'warning', 'danger', 'info', 'neutral'], true)
                ? $rawTone
                : 'neutral';

            return new SubmissionHistoryEntry(
                cycle: (int) ($data['cycle'] ?? 1),
                actorName: (string) ($data['actorName'] ?? ''),
                stepLabel: (string) ($data['stepLabel'] ?? ''),
                action: (string) ($data['action'] ?? ''),
                tone: $tone,
                occurredAt: $this->parseDate($data['occurredAt'] ?? null),
                note: isset($data['note']) && is_string($data['note']) ? $data['note'] : null,
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDecision(SupervisorDecisionRecord $d): array
    {
        return [
            'id' => $d->id,
            'submissionId' => $d->submissionId,
            'cycle' => $d->cycle,
            'groupId' => $d->groupId,
            'groupCode' => $d->groupCode,
            'title' => $d->title,
            'memberNames' => array_values($d->memberNames),
            'stageId' => $d->stageId,
            'stageName' => $d->stageName,
            'decidedByUserId' => $d->decidedByUserId,
            'decidedByName' => $d->decidedByName,
            'decidedAt' => $d->decidedAt->format(DATE_ATOM),
            'approved' => $d->approved,
            'note' => $d->note,
            'fileMarks' => $d->fileMarks,
            'files' => array_values(array_map(
                static fn (SupervisorReviewFileRow $f): array => [
                    'key' => $f->key,
                    'label' => $f->label,
                    'fileName' => $f->fileName,
                    'sizeLabel' => $f->sizeLabel,
                    'fileId' => $f->fileId,
                ],
                $d->files,
            )),
            'rejectedFileLabels' => array_values($d->rejectedFileLabels),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hydrateDecision(array $data): ?SupervisorDecisionRecord
    {
        try {
            $files = [];
            foreach ((array) ($data['files'] ?? []) as $f) {
                if (is_array($f)) {
                    $files[] = new SupervisorReviewFileRow(
                        key: (string) ($f['key'] ?? ''),
                        label: (string) ($f['label'] ?? ''),
                        fileName: (string) ($f['fileName'] ?? ''),
                        sizeLabel: (string) ($f['sizeLabel'] ?? '1 KB'),
                        fileId: isset($f['fileId']) && is_numeric($f['fileId']) ? (int) $f['fileId'] : null,
                    );
                }
            }

            $marks = [];
            foreach ((array) ($data['fileMarks'] ?? []) as $k => $v) {
                if (is_string($k) && is_string($v)) {
                    $marks[$k] = $v;
                }
            }

            return new SupervisorDecisionRecord(
                id: (string) ($data['id'] ?? ''),
                submissionId: (int) ($data['submissionId'] ?? 0),
                cycle: (int) ($data['cycle'] ?? 1),
                groupId: (int) ($data['groupId'] ?? 0),
                groupCode: (string) ($data['groupCode'] ?? ''),
                title: (string) ($data['title'] ?? ''),
                memberNames: array_values(array_map('strval', (array) ($data['memberNames'] ?? []))),
                stageId: (int) ($data['stageId'] ?? 0),
                stageName: (string) ($data['stageName'] ?? ''),
                decidedByUserId: (int) ($data['decidedByUserId'] ?? 0),
                decidedByName: (string) ($data['decidedByName'] ?? ''),
                decidedAt: $this->parseDate($data['decidedAt'] ?? null),
                approved: (bool) ($data['approved'] ?? false),
                note: isset($data['note']) && is_string($data['note']) ? $data['note'] : null,
                fileMarks: $marks,
                files: $files,
                rejectedFileLabels: array_values(array_map('strval', (array) ($data['rejectedFileLabels'] ?? []))),
            );
        } catch (Throwable) {
            return null;
        }
    }

    private function parseDate(mixed $raw): DateTimeImmutable
    {
        if (is_string($raw) && $raw !== '') {
            try {
                return new DateTimeImmutable($raw);
            } catch (Throwable) {
                // Fallback ke waktu sekarang bila string tanggal tidak valid.
            }
        }

        return new DateTimeImmutable;
    }

    /**
     * @return array<string, list<string>>
     */
    private function readExamFilePreviews(): array
    {
        if (! $this->useFileCache() && ! $this->hasSession()) {
            return $this->memoryExamFilePreviews;
        }

        $decoded = $this->readJsonPayload(self::KEY_EXAM_FILE_PREVIEWS);
        $map = [];
        foreach ($decoded as $scope => $keys) {
            if (! is_string($scope) || ! is_array($keys)) {
                continue;
            }
            $cleanKeys = [];
            foreach ($keys as $k) {
                if (is_string($k) && $k !== '' && ! in_array($k, $cleanKeys, true)) {
                    $cleanKeys[] = $k;
                }
            }
            $map[$scope] = $cleanKeys;
        }

        return $map;
    }

    /**
     * @param  array<string, list<string>>  $map
     */
    private function writeExamFilePreviews(array $map): void
    {
        $this->memoryExamFilePreviews = $map;

        if ($this->useFileCache() || $this->hasSession()) {
            $this->writeJsonPayload(self::KEY_EXAM_FILE_PREVIEWS, $map);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readExamPreviewAuditLogs(): array
    {
        if (! $this->useFileCache() && ! $this->hasSession()) {
            return $this->memoryExamPreviewAuditLogs;
        }

        $decoded = $this->readJsonPayload(self::KEY_EXAM_PREVIEW_AUDIT_LOGS);
        $logs = [];
        foreach ($decoded as $row) {
            if (is_array($row)) {
                $logs[] = $row;
            }
        }

        return $logs;
    }

    /**
     * @param  list<array<string, mixed>>  $logs
     */
    private function writeExamPreviewAuditLogs(array $logs): void
    {
        $this->memoryExamPreviewAuditLogs = $logs;

        if ($this->useFileCache() || $this->hasSession()) {
            $this->writeJsonPayload(self::KEY_EXAM_PREVIEW_AUDIT_LOGS, $logs);
        }
    }
}
