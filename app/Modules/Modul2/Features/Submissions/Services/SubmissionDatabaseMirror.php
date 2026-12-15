<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Modules\Modul2\Features\Submissions\Data\ApprovalStep;
use App\Modules\Modul2\Features\Submissions\Data\AssessmentSubmissionRecord;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionHistoryEntry;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Jembatan M06 → M07: pengajuan seminar/sidang disimpan alur M06 di SubmissionStore, sedangkan Penjadwalan (M07),
 * Dashboard, dan Ruang Ujian membaca tabel assessment_submissions. Setiap penyimpanan di store dicerminkan ke tabel itu.
 *
 * Persetujuan Koordinator (status Approved) menjadi ready_to_schedule sehingga kelompok masuk antrean "Perlu dijadwalkan".
 * Baris yang sudah maju di database (scheduled, completed, retake_required) tidak pernah diturunkan lagi.
 */
final class SubmissionDatabaseMirror
{
    private const LOCKED = ['scheduled', 'completed', 'retake_required'];

    /** Status store → status tabel assessment_submissions; null = tidak dicerminkan (draf). */
    public static function databaseStatus(SubmissionStatus $status): ?string
    {
        return match ($status) {
            SubmissionStatus::Draft => null,
            SubmissionStatus::PendingSupervisor => 'gate_passed',
            SubmissionStatus::PendingBaaf, SubmissionStatus::PendingCoordinator => 'supervisor_approved',
            SubmissionStatus::Approved => 'ready_to_schedule',
            SubmissionStatus::Rejected => 'rejected',
        };
    }

    /**
     * Temuan demo 41: status pengajuan dari tabel assessment_submissions (sumber kebenaran untuk M07/M08).
     * Dipakai SubmissionStore bila cache tidak berisi pengajuan atau tertinggal dari database (mis. cache dibersihkan).
     * Percobaan yang harus diulang (retake_required) tidak dikembalikan agar mahasiswa dapat mengajukan lagi.
     */
    public function recordFromDatabase(int $groupId, int $stageId): ?AssessmentSubmissionRecord
    {
        if (! config('modul2.mirror_submissions', true)) {
            return null;
        }

        try {
            $row = DB::table('assessment_submissions as s')
                ->leftJoin('users as u', 'u.id', '=', 's.submitted_by')
                ->where('s.ta_group_id', $groupId)->where('s.stage_id', $stageId)
                ->orderByDesc('s.attempt_no')
                ->first(['s.id', 's.attempt_no', 's.cycle', 's.status', 's.submitted_by', 's.submitted_at', 'u.name']);
        } catch (Throwable) {
            return null;
        }

        $status = match ($row?->status) {
            'gate_passed' => SubmissionStatus::PendingSupervisor,
            'supervisor_approved' => SubmissionStatus::PendingCoordinator,
            'ready_to_schedule', 'scheduled', 'completed' => SubmissionStatus::Approved,
            'rejected' => SubmissionStatus::Rejected,
            default => null,
        };

        if ($row === null || $status === null) {
            return null;
        }

        return new AssessmentSubmissionRecord(
            id: (int) $row->id,
            groupId: $groupId,
            stageId: $stageId,
            attemptNo: (int) $row->attempt_no,
            cycle: max(1, (int) $row->cycle),
            status: $status,
            approvalChain: ApprovalStep::defaultChain(),
            submittedBy: (int) $row->submitted_by,
            submittedByName: (string) ($row->name ?? 'Mahasiswa'),
            submittedAt: new DateTimeImmutable((string) ($row->submitted_at ?? 'now')),
        );
    }

    /**
     * Nomor percobaan terakhir yang harus diulang (retake_required), null bila percobaan terakhir bukan ulangan.
     * Dipakai agar pengajuan lama di cache tidak menahan pengajuan ulang (DEF-BB-008).
     */
    public function retakeAttempt(int $groupId, int $stageId): ?int
    {
        if (! config('modul2.mirror_submissions', true)) {
            return null;
        }

        try {
            $row = DB::table('assessment_submissions')->where('ta_group_id', $groupId)->where('stage_id', $stageId)
                ->orderByDesc('attempt_no')->first(['attempt_no', 'status']);
        } catch (Throwable) {
            return null;
        }

        return $row !== null && $row->status === 'retake_required' ? (int) $row->attempt_no : null;
    }

    /**
     * Pasangan (kelompok, tahap) yang punya pengajuan di assessment_submissions (13 Des 2026), untuk SubmissionStore::all().
     *
     * @return list<array{0: int, 1: int}>
     */
    public function keysFromDatabase(): array
    {
        if (! config('modul2.mirror_submissions', true)) {
            return [];
        }

        try {
            return DB::table('assessment_submissions')->select('ta_group_id', 'stage_id')->distinct()->get()
                ->map(fn ($r) => [(int) $r->ta_group_id, (int) $r->stage_id])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** Cerminkan satu pengajuan; galat dicatat tetapi tidak menggagalkan alur pengguna. */
    public function sync(AssessmentSubmissionRecord $record): bool
    {
        if (! config('modul2.mirror_submissions', true)) {
            return false;
        }

        $status = self::databaseStatus($record->status);
        if ($status === null) {
            return false;
        }

        try {
            // Kelompok, tahap, dan pengaju harus ada di database (data contoh kontrak palsu tidak selalu ada).
            if (! DB::table('ta_groups')->where('id', $record->groupId)->exists()
                || ! DB::table('stages')->where('id', $record->stageId)->exists()
                || ! DB::table('users')->where('id', $record->submittedBy)->exists()) {
                return false;
            }

            $row = DB::table('assessment_submissions')
                ->where('ta_group_id', $record->groupId)->where('stage_id', $record->stageId)->where('attempt_no', $record->attemptNo)
                ->first(['id', 'status']);

            if ($row !== null && in_array($row->status, self::LOCKED, true)) {
                return false;
            }

            $values = [
                'cycle' => $record->cycle,
                'status' => $status,
                'submitted_by' => $record->submittedBy,
                'submitted_at' => $record->submittedAt,
                'decision_history' => json_encode(array_map(fn (SubmissionHistoryEntry $e): array => [
                    'cycle' => $e->cycle, 'actor' => $e->actorName, 'step' => $e->stepLabel, 'action' => $e->action,
                    'note' => $e->note, 'at' => $e->occurredAt->format(DATE_ATOM),
                ], $record->history), JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ];

            if ($row === null) {
                DB::table('assessment_submissions')->insert($values + [
                    'ta_group_id' => $record->groupId, 'stage_id' => $record->stageId, 'attempt_no' => $record->attemptNo, 'created_at' => now(),
                ]);
            } else {
                DB::table('assessment_submissions')->where('id', $row->id)->update($values);
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Pengajuan gagal dicerminkan ke assessment_submissions.', [
                'group' => $record->groupId, 'stage' => $record->stageId, 'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
