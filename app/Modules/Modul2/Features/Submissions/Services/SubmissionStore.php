<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use Illuminate\Container\Attributes\Singleton;

/**
 * Penyimpanan sementara pengajuan seminar/sidang berbasis sesi & memori.
 * Digunakan selama tabel migrasi Modul 2 belum dibuat (sesuai aturan arsitektur K5).
 */
#[Singleton]
final class SubmissionStore
{
    private const SESSION_RECORDS = 'modul2.submissions.records';

    private const SESSION_GATE_LOGS = 'modul2.submissions.gate_logs';

    private const SESSION_ACTIVE_STAGE = 'modul2.submissions.active_stage';

    private const SESSION_NEXT_ID = 'modul2.submissions.next_id';

    /** @var array<string, AssessmentSubmissionRecord> */
    private array $memoryRecords = [];

    /** @var array<string, list<SubmissionHistoryEntry>> */
    private array $memoryGateLogs = [];

    /** @var array<int, int> */
    private array $memoryActiveStage = [];

    private int $memoryNextId = 1001;

    public function find(int $groupId, int $stageId): ?AssessmentSubmissionRecord
    {
        $records = $this->readRecords();

        return $records[$this->key($groupId, $stageId)] ?? null;
    }

    public function save(AssessmentSubmissionRecord $record): AssessmentSubmissionRecord
    {
        $records = $this->readRecords();
        $records[$this->key($record->groupId, $record->stageId)] = $record;
        $this->writeRecords($records);

        return $record;
    }

    public function nextSubmissionId(): int
    {
        if ($this->hasSession()) {
            $next = (int) session()->get(self::SESSION_NEXT_ID, 1001);
            session()->put(self::SESSION_NEXT_ID, $next + 1);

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

    public function setActiveStageOverride(int $groupId, int $stageId): void
    {
        if ($this->hasSession()) {
            /** @var array<int, int> $map */
            $map = session()->get(self::SESSION_ACTIVE_STAGE, []);
            $map[$groupId] = $stageId;
            session()->put(self::SESSION_ACTIVE_STAGE, $map);

            return;
        }

        $this->memoryActiveStage[$groupId] = $stageId;
    }

    public function activeStageOverride(int $groupId): ?int
    {
        if ($this->hasSession()) {
            /** @var array<int, int> $map */
            $map = session()->get(self::SESSION_ACTIVE_STAGE, []);

            return $map[$groupId] ?? null;
        }

        return $this->memoryActiveStage[$groupId] ?? null;
    }

    public function clear(): void
    {
        $this->memoryRecords = [];
        $this->memoryGateLogs = [];
        $this->memoryActiveStage = [];
        $this->memoryNextId = 1001;

        if ($this->hasSession()) {
            session()->forget([
                self::SESSION_RECORDS,
                self::SESSION_GATE_LOGS,
                self::SESSION_ACTIVE_STAGE,
                self::SESSION_NEXT_ID,
            ]);
        }
    }

    private function key(int $groupId, int $stageId): string
    {
        return "{$groupId}:{$stageId}";
    }

    private function hasSession(): bool
    {
        return app()->bound('session.store') && request()->hasSession();
    }

    /**
     * @return array<string, AssessmentSubmissionRecord>
     */
    private function readRecords(): array
    {
        if ($this->hasSession()) {
            /** @var array<string, AssessmentSubmissionRecord> $records */
            $records = session()->get(self::SESSION_RECORDS, []);

            return $records;
        }

        return $this->memoryRecords;
    }

    /**
     * @param  array<string, AssessmentSubmissionRecord>  $records
     */
    private function writeRecords(array $records): void
    {
        $this->memoryRecords = $records;

        if ($this->hasSession()) {
            session()->put(self::SESSION_RECORDS, $records);
        }
    }

    /**
     * @return array<string, list<SubmissionHistoryEntry>>
     */
    private function readGateLogs(): array
    {
        if ($this->hasSession()) {
            /** @var array<string, list<SubmissionHistoryEntry>> $logs */
            $logs = session()->get(self::SESSION_GATE_LOGS, []);

            return $logs;
        }

        return $this->memoryGateLogs;
    }

    /**
     * @param  array<string, list<SubmissionHistoryEntry>>  $logs
     */
    private function writeGateLogs(array $logs): void
    {
        $this->memoryGateLogs = $logs;

        if ($this->hasSession()) {
            session()->put(self::SESSION_GATE_LOGS, $logs);
        }
    }
}
