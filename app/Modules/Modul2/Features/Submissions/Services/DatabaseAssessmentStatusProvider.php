<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Contracts\Modul2\Assessment\AssessmentPhase;
use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Contracts\Modul2\Assessment\StageAssessmentStatus;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Status tiap tahap asesmen kelompok untuk Modul 1 (PB-B55, T6-13), tanpa data nilai.
 * Dibaca dari pengajuan terakhir per tahap; tahap yang belum pernah diajukan tidak dilaporkan
 * (kontrak membacanya sebagai belum dimulai).
 */
final class DatabaseAssessmentStatusProvider implements AssessmentStatusProvider
{
    public function forGroup(int $groupId): array
    {
        return $this->forGroups([$groupId])[$groupId];
    }

    public function forGroups(array $groupIds): array
    {
        $statuses = array_fill_keys($groupIds, []);
        if ($groupIds === []) {
            return $statuses;
        }

        $latest = DB::table('assessment_submissions')->whereIn('ta_group_id', $groupIds)->orderBy('id')
            ->get(['id', 'ta_group_id', 'stage_id', 'status'])
            ->keyBy(static fn (object $row): string => $row->ta_group_id.':'.$row->stage_id);
        if ($latest->isEmpty()) {
            return $statuses;
        }

        $schedules = DB::table('assessment_schedules')
            ->whereIn('assessment_submission_id', $latest->pluck('id'))
            ->get(['id', 'assessment_submission_id', 'exam_date', 'start_time', 'status'])
            ->keyBy('assessment_submission_id');
        $results = $this->resultsBySchedule($schedules->pluck('id'));
        $revisionDone = DB::table('revisions')
            ->whereIn('assessment_result_id', $results->pluck('id'))
            ->where('status', 'completed')
            ->pluck('assessment_result_id')
            ->flip();

        foreach ($latest as $row) {
            $schedule = $schedules->get($row->id);
            $result = $schedule === null ? null : $results->get($schedule->id);
            // Draf jadwal belum boleh terlihat Modul 1; bila hasil sudah ada, sidangnya memang sudah berlangsung.
            $scheduledAt = $schedule !== null && ($schedule->status === 'published' || $result !== null)
                ? CarbonImmutable::parse(substr((string) $schedule->exam_date, 0, 10).' '.$schedule->start_time, 'Asia/Jakarta')
                : null;
            $outcome = $result === null ? null : AssessmentOutcome::from((string) $result->outcome);

            $statuses[(int) $row->ta_group_id][] = new StageAssessmentStatus(
                groupId: (int) $row->ta_group_id,
                stageId: (int) $row->stage_id,
                phase: $this->phase(
                    (string) $row->status,
                    $outcome,
                    $result !== null && $revisionDone->has($result->id),
                    $scheduledAt,
                ),
                scheduledAt: $scheduledAt,
                resultLabel: $outcome?->label(),
            );
        }

        return $statuses;
    }

    /**
     * @param  Collection<int, mixed>  $scheduleIds
     * @return Collection<int, object>
     */
    private function resultsBySchedule(Collection $scheduleIds): Collection
    {
        return DB::table('assessment_results')->whereIn('assessment_schedule_id', $scheduleIds)
            ->get(['id', 'assessment_schedule_id', 'outcome'])
            ->keyBy('assessment_schedule_id');
    }

    /**
     * Hasil sidang didahulukan daripada status pengajuan: tahap selesai bila Lulus Tanpa Perbaikan, atau Lulus
     * Dengan Perbaikan yang revisinya sudah disetujui seluruh dosen (status pengajuan boleh masih `scheduled`).
     */
    private function phase(string $status, ?AssessmentOutcome $outcome, bool $revisionDone, ?CarbonImmutable $scheduledAt): AssessmentPhase
    {
        if ($outcome !== null) {
            return match ($outcome) {
                AssessmentOutcome::PassedWithoutRevision => AssessmentPhase::Completed,
                AssessmentOutcome::PassedWithRevision => $revisionDone ? AssessmentPhase::Completed : AssessmentPhase::Revision,
                AssessmentOutcome::FailedRetake => AssessmentPhase::Held,
            };
        }

        return match (true) {
            $status === 'completed' => AssessmentPhase::Completed,
            in_array($status, ['gate_failed', 'rejected'], true) => AssessmentPhase::NotStarted,
            $scheduledAt === null => AssessmentPhase::Submitted,
            $scheduledAt->isPast() => AssessmentPhase::Held,
            default => AssessmentPhase::Scheduled,
        };
    }
}
