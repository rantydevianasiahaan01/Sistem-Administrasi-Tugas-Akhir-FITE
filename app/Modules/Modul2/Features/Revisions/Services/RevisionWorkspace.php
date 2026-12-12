<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet as FeedbackSheetData;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use App\Modules\Modul2\Features\Assessment\Models\AssessmentResult;
use App\Modules\Modul2\Features\Assessment\Models\FeedbackSheet;
use App\Modules\Modul2\Features\Assessment\Models\MinutesSubmission;
use App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace;
use App\Modules\Modul2\Features\Revisions\Data\RevisionApprovalDecision;
use App\Modules\Modul2\Features\Revisions\Data\RevisionApprovalResult;
use App\Modules\Modul2\Features\Revisions\Data\RevisionDueDateResult;
use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionResponse;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionSubmissionRecord;
use App\Modules\Modul2\Features\Revisions\Data\RevisionSubmissionResult;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Models\RevisionSubmission;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Membaca dan menyimpan data halaman Revisi (M09) dari PostgreSQL lewat model Eloquent.
 * Logika aturan tetap di RevisionSubmissionService; kelas ini hanya memuat data dan menyimpan hasilnya.
 */
final class RevisionWorkspace
{
    /**
     * Urutan tampil dan label per peran dosen.
     *
     * @var array<string, array{title: string, tableRole: string, summaryRole: string}>
     */
    private const ROLES = [
        'examiner_1' => ['title' => 'Penguji 1 (Ketua Penguji)', 'tableRole' => 'Penguji 1 · Ketua Penguji', 'summaryRole' => 'Ketua Penguji'],
        'examiner_2' => ['title' => 'Penguji 2 (Anggota Penguji)', 'tableRole' => 'Penguji 2 · Anggota Penguji', 'summaryRole' => 'Anggota Penguji'],
        'supervisor_1' => ['title' => 'Pembimbing 1 (Ketua Sidang)', 'tableRole' => 'Pembimbing 1 · Ketua Sidang', 'summaryRole' => 'Ketua Sidang'],
        'supervisor_2' => ['title' => 'Pembimbing 2', 'tableRole' => 'Pembimbing 2', 'summaryRole' => 'Pembimbing 2'],
    ];

    /** @var array<string, string> */
    private const OUTCOME_LABELS = [
        'passed_without_revision' => 'Lulus Tanpa Perbaikan',
        'passed_with_revision' => 'Lulus Dengan Perbaikan',
        'failed_retake' => 'Tidak Lulus, Seminar Ulang',
    ];

    /**
     * F09.1: buka revisi wajib untuk keputusan "Lulus Dengan Perbaikan". Aturan ada di RevisionListService;
     * revisi yang sudah ada untuk keputusan yang sama dikembalikan apa adanya (idempoten).
     */
    public function openFromDecision(AssessmentResult $result, AssessmentDecision $decision, int $groupId, RevisionListService $rules): ?Revision
    {
        if (! $decision->opensRevision()) {
            return null;
        }

        $existing = Revision::query()->where('assessment_result_id', $result->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        $sheets = FeedbackSheet::query()
            ->where('assessment_schedule_id', $result->assessment_schedule_id)->where('status', FeedbackSheetStatus::Submitted)->get()
            ->map(fn (FeedbackSheet $m): FeedbackSheetData => new FeedbackSheetData(
                lecturerId: $m->lecturer_id,
                lecturerRole: $m->lecturer_role,
                content: $m->content,
                feedbackFileId: $m->feedback_file_id,
                version: $m->version,
                status: $m->status,
                submittedAt: $m->submitted_at === null ? null : CarbonImmutable::instance($m->submitted_at)->toDateTimeImmutable(),
            ))->all();

        $record = $rules->openFromDecision($result->id, $groupId, $decision, $sheets);

        return Revision::query()->create([
            'assessment_result_id' => $record->assessmentResultId,
            'ta_group_id' => $record->taGroupId,
            'status' => $record->status,
            'due_date' => null,
        ]);
    }

    /** Revisi terbaru milik kelompok, atau null bila belum ada keputusan yang membuka revisi. */
    public function find(int $groupId): ?Revision
    {
        return Revision::query()->where('ta_group_id', $groupId)->latest('id')->first();
    }

    /**
     * Tahap yang mengunci tahap ke-$index: tahap terkonfigurasi terdekat sebelumnya yang belum tuntas.
     *
     * @param  list<array{configured: bool, cleared: bool, name: string}>  $stages
     * @return array{configured: bool, cleared: bool, name: string}|null
     */
    public static function blockingStage(array $stages, int $index): ?array
    {
        for ($i = $index - 1; $i >= 0; $i--) {
            if ($stages[$i]['configured']) {
                return $stages[$i]['cleared'] ? null : $stages[$i];
            }
        }

        return null;
    }

    /** Revisi kelompok pada satu tahap asesmen (lewat hasil sidang → jadwal → pengajuan tahap itu). */
    public function findForStage(int $groupId, int $stageId): ?Revision
    {
        return Revision::query()
            ->where('revisions.ta_group_id', $groupId)
            ->join('assessment_results as ar', 'ar.id', '=', 'revisions.assessment_result_id')
            ->join('assessment_schedules as sc', 'sc.id', '=', 'ar.assessment_schedule_id')
            ->join('assessment_submissions as su', 'su.id', '=', 'sc.assessment_submission_id')
            ->where('su.stage_id', $stageId)
            ->orderByDesc('revisions.id')
            ->select('revisions.*')
            ->first();
    }

    /**
     * Temuan demo 23/27: ringkasan per tahap asesmen kelompok, berurutan. Tahap "tuntas" bila hasil sidang Lulus
     * Tanpa Perbaikan atau revisinya sudah disetujui seluruh dosen; tahap berikutnya baru terbuka setelah itu.
     *
     * "configured" = tahap itu ada di konfigurasi prodi; tab tahap lain hanya tampilan dan tidak pernah mengunci.
     *
     * @return list<array{id: int, name: string, configured: bool, revision: ?Revision, outcome: ?string, cleared: bool}>
     */
    public function stageOverview(int $groupId): array
    {
        $rows = [];

        foreach (app(ExamRoomWorkspace::class)->stages($groupId) as $stage) {
            $outcome = $stage['id'] > 0
                ? DB::table('assessment_results as ar')
                    ->join('assessment_schedules as sc', 'sc.id', '=', 'ar.assessment_schedule_id')
                    ->join('assessment_submissions as su', 'su.id', '=', 'sc.assessment_submission_id')
                    ->where('su.ta_group_id', $groupId)->where('su.stage_id', $stage['id'])
                    ->orderByDesc('ar.id')->value('ar.outcome')
                : null;
            $revision = $stage['id'] > 0 ? $this->findForStage($groupId, $stage['id']) : null;

            $rows[] = [
                'id' => $stage['id'],
                'name' => $stage['name'],
                'configured' => $stage['id'] > 0,
                'revision' => $revision,
                'outcome' => $outcome === null ? null : (string) $outcome,
                'cleared' => $outcome === 'passed_without_revision' || $revision?->status === RevisionStatus::Completed,
            ];
        }

        return $rows;
    }

    /**
     * Lembar masukan aktif (versi terkirim terbaru per dosen) beserta nama dosen dan berkasnya.
     *
     * @return list<array<string, mixed>>
     */
    public function lecturers(Revision $revision): array
    {
        $scheduleId = $revision->assessmentResult->assessment_schedule_id;

        $latest = FeedbackSheet::query()
            ->where('assessment_schedule_id', $scheduleId)
            ->where('status', FeedbackSheetStatus::Submitted->value)
            ->orderBy('version')
            ->get()
            ->keyBy('lecturer_id');

        $names = User::query()->whereIn('id', $latest->keys())->pluck('name', 'id');
        $files = $this->fileNames($latest->pluck('feedback_file_id')->filter()->all());

        $rows = [];
        foreach ($latest as $sheet) {
            $meta = self::ROLES[$sheet->lecturer_role] ?? null;
            if ($meta === null) {
                continue;
            }

            $name = (string) ($names[$sheet->lecturer_id] ?? '—');
            $submittedAt = CarbonImmutable::instance($sheet->submitted_at);

            $rows[$sheet->lecturer_role] = $meta + [
                'id' => $sheet->lecturer_id,
                'role' => $sheet->lecturer_role,
                'name' => $name,
                'shortName' => trim(explode(',', $name)[0]),
                'file' => $files[$sheet->feedback_file_id] ?? 'Lembar feedback.pdf',
                'submittedAt' => $submittedAt,
                'sheetId' => $sheet->id,
                'sheet' => new FeedbackSheetData(
                    $sheet->lecturer_id, $sheet->lecturer_role, $sheet->content, $sheet->feedback_file_id,
                    $sheet->version, FeedbackSheetStatus::Submitted, $submittedAt->toDateTimeImmutable(),
                ),
            ];
        }

        $ordered = [];
        foreach (array_keys(self::ROLES) as $role) {
            if (isset($rows[$role])) {
                $ordered[] = $rows[$role];
            }
        }

        return $ordered;
    }

    /**
     * Berita acara terbaru dari hasil sidang, termasuk status konfirmasi dosen.
     *
     * @return array{number: string, outcome: string, fileName: string, uploadedBy: string, submittedAt: CarbonImmutable, confirmed: bool, content: string}|null
     */
    public function minutes(Revision $revision): ?array
    {
        $result = $revision->assessmentResult;
        $minutes = MinutesSubmission::query()->with('confirmations')->find($result->minutes_submission_id);

        if ($minutes === null) {
            return null;
        }

        $outcome = $minutes->outcome instanceof AssessmentOutcome ? $minutes->outcome->value : (string) $minutes->outcome;

        return [
            'number' => $minutes->minutes_number,
            'outcome' => self::OUTCOME_LABELS[$outcome] ?? $outcome,
            'fileId' => (int) $minutes->file_id,
            'fileName' => $this->fileNames([$minutes->file_id])[$minutes->file_id] ?? 'Berita acara.pdf',
            'uploadedBy' => (string) User::query()->whereKey($minutes->submitted_by)->value('name'),
            'submittedAt' => CarbonImmutable::instance($minutes->submitted_at),
            'confirmed' => $minutes->confirmations->count() >= 3,
            'content' => "Berita acara nomor {$minutes->minutes_number}.",
        ];
    }

    /**
     * Seluruh kiriman revisi, lama ke baru.
     *
     * @return list<array{record: RevisionSubmissionRecord, fileName: string}>
     */
    public function submissions(Revision $revision): array
    {
        $rows = $revision->submissions()->with('responses.feedbackSheet')->orderBy('version')->get();
        $files = $this->fileNames($rows->pluck('file_id')->all());

        return $rows->map(fn (RevisionSubmission $row): array => [
            'record' => new RevisionSubmissionRecord(
                $row->version,
                $row->file_id,
                $row->note,
                $row->responses->map(fn ($r): RevisionResponse => new RevisionResponse(
                    $r->feedbackSheet->lecturer_id, $r->feedbackSheet->version, $r->response,
                ))->all(),
                $row->submitted_by,
                CarbonImmutable::instance($row->submitted_at)->toDateTimeImmutable(),
            ),
            'fileName' => $files[$row->file_id] ?? 'Berkas revisi.pdf',
        ])->all();
    }

    /**
     * Keputusan dosen pada kiriman terakhir, per id dosen.
     *
     * @return array<int, array{decision: string, note: ?string}>
     */
    public function decisions(Revision $revision): array
    {
        $latest = $revision->submissions()->orderByDesc('version')->first();
        $decisions = [];

        foreach ($latest?->approvals ?? [] as $approval) {
            $decisions[$approval->lecturer_id] = [
                'decision' => $approval->decision->value,
                'note' => $approval->note,
            ];
        }

        return $decisions;
    }

    /** Mahasiswa perlu mengunggah: kiriman pertama, atau setelah revisi dikembalikan. */
    public function needsUpload(Revision $revision): bool
    {
        return $revision->status === RevisionStatus::Returned
            || ($revision->status === RevisionStatus::InProgress && ! $revision->submissions()->exists());
    }

    public function needsUploadForGroup(int $groupId): bool
    {
        $revision = $this->find($groupId);

        return $revision !== null && $this->needsUpload($revision);
    }

    public function latestSubmission(Revision $revision): ?RevisionSubmissionRecord
    {
        $all = $this->submissions($revision);

        return $all === [] ? null : $all[count($all) - 1]['record'];
    }

    /** Simpan kiriman revisi beserta tanggapan per lembar masukan dan ubah status revisi. */
    public function saveSubmission(Revision $revision, RevisionSubmissionResult $result): RevisionSubmission
    {
        $sheetIds = collect($this->lecturers($revision))->mapWithKeys(fn (array $l): array => [$l['id'].'-'.$l['sheet']->version => $l['sheetId']]);

        return DB::transaction(function () use ($revision, $result, $sheetIds): RevisionSubmission {
            $record = $result->submission;

            $submission = $revision->submissions()->create([
                'version' => $record->version,
                'file_id' => $record->fileId,
                'note' => $record->note,
                'submitted_by' => $record->submittedBy,
                'submitted_at' => $record->submittedAt,
            ]);

            foreach ($record->responses as $response) {
                $submission->responses()->create([
                    'feedback_sheet_id' => $sheetIds[$response->lecturerId.'-'.$response->feedbackVersion],
                    'response' => $response->response,
                ]);
            }

            $revision->forceFill([
                'status' => $result->to,
                'decision_history' => [...($revision->decision_history ?? []), $result->historyEntry],
            ])->save();

            return $submission;
        });
    }

    /**
     * Revisi pada jadwal yang lembar masukannya dikirim dosen ini (dosen penilai pada kelompok tersebut), terbaru dulu.
     *
     * @return Collection<int, Revision>
     */
    public function forLecturer(int $lecturerId): Collection
    {
        $schedules = FeedbackSheet::query()
            ->where('lecturer_id', $lecturerId)
            ->where('status', FeedbackSheetStatus::Submitted->value)
            ->pluck('assessment_schedule_id')->unique();

        $resultIds = AssessmentResult::query()->whereIn('assessment_schedule_id', $schedules)->pluck('id');

        return Revision::query()->whereIn('assessment_result_id', $resultIds)->orderByDesc('id')->get();
    }

    /** Peran dosen pada revisi (dari lembar masukannya), atau null bila bukan dosen penilai kelompok ini. */
    public function lecturerRole(Revision $revision, int $lecturerId): ?string
    {
        return FeedbackSheet::query()
            ->where('assessment_schedule_id', $revision->assessmentResult->assessment_schedule_id)
            ->where('lecturer_id', $lecturerId)
            ->where('status', FeedbackSheetStatus::Submitted->value)
            ->value('lecturer_role');
    }

    /**
     * Peran yang wajib menyetujui: peran pemilik lembar masukan aktif.
     *
     * @return list<string>
     */
    public function requiredRoles(Revision $revision): array
    {
        return array_values(array_column($this->lecturers($revision), 'role'));
    }

    /**
     * Keputusan pada kiriman terakhir menurut peran (putaran berjalan).
     *
     * @return array<string, RevisionApprovalDecision>
     */
    public function decisionsByRole(Revision $revision): array
    {
        $latest = $revision->submissions()->orderByDesc('version')->first();
        $byRole = [];

        foreach ($latest?->approvals ?? [] as $approval) {
            $byRole[$approval->lecturer_role] = $approval->decision;
        }

        return $byRole;
    }

    /** Menunggu keputusan dosen ini: revisi berjalan, sudah ada kiriman, dan dosen belum memutuskan pada kiriman itu. */
    public function awaitsDecisionOf(Revision $revision, int $lecturerId): bool
    {
        if ($revision->status !== RevisionStatus::InProgress) {
            return false;
        }

        $latest = $revision->submissions()->orderByDesc('version')->first();

        return $latest !== null && ! $latest->approvals()->where('lecturer_id', $lecturerId)->exists();
    }

    /**
     * Temuan demo 26: revisi kelompok yang dinilai dosen ini, per tahap asesmen, untuk Persetujuan › tab Revisi.
     * "menunggu" = kiriman terakhir mahasiswa belum diputuskan dosen ini.
     *
     * @return list<array{revision: Revision, stageId: int, stageName: string, scheduleId: int, menunggu: bool, latest: ?RevisionSubmissionRecord}>
     */
    public function lecturerRows(int $lecturerId): array
    {
        $rows = [];

        foreach ($this->forLecturer($lecturerId) as $revision) {
            $scheduleId = (int) $revision->assessmentResult->assessment_schedule_id;
            $stage = DB::table('assessment_schedules as sc')
                ->join('assessment_submissions as su', 'su.id', '=', 'sc.assessment_submission_id')
                ->join('stages as st', 'st.id', '=', 'su.stage_id')
                ->where('sc.id', $scheduleId)->first(['st.id', 'st.name']);

            $rows[] = [
                'revision' => $revision,
                'stageId' => (int) ($stage->id ?? 0),
                'stageName' => (string) ($stage->name ?? ''),
                'scheduleId' => $scheduleId,
                'menunggu' => $this->awaitsDecisionOf($revision, $lecturerId),
                'latest' => $this->latestSubmission($revision),
            ];
        }

        return $rows;
    }

    public function pendingCountFor(int $lecturerId): int
    {
        return $this->forLecturer($lecturerId)->filter(fn (Revision $r): bool => $this->awaitsDecisionOf($r, $lecturerId))->count();
    }

    /** Simpan keputusan dosen pada kiriman terakhir dan perbarui status revisi (F09.3). */
    public function saveDecision(Revision $revision, RevisionApprovalResult $result): void
    {
        DB::transaction(function () use ($revision, $result): void {
            $latest = $revision->submissions()->orderByDesc('version')->firstOrFail();

            $latest->approvals()->create([
                'lecturer_id' => $result->lecturerId,
                'lecturer_role' => $result->lecturerRole,
                'decision' => $result->decision,
                'note' => $result->note,
                'decided_at' => $result->decidedAt,
            ]);

            $revision->forceFill([
                'status' => $result->to,
                'completed_at' => $result->completedAt,
                'decision_history' => [...($revision->decision_history ?? []), $result->historyEntry],
            ])->save();
        });
    }

    /** Tanggal pelaksanaan sidang yang menjadi batas bawah tenggat revisi. */
    public function examDate(Revision $revision): CarbonImmutable
    {
        $date = DB::table('assessment_schedules')
            ->where('id', $revision->assessmentResult->assessment_schedule_id)
            ->value('exam_date');

        return CarbonImmutable::parse((string) $date, 'Asia/Jakarta');
    }

    /** Simpan tenggat yang ditetapkan Ketua Sidang beserta riwayatnya (F09.4). */
    public function saveDueDate(Revision $revision, RevisionDueDateResult $result): void
    {
        $revision->forceFill([
            'due_date' => $result->dueDate->format('Y-m-d'),
            'due_set_by' => $result->dueSetBy,
            'due_set_at' => $result->dueSetAt,
            'decision_history' => [...($revision->decision_history ?? []), $result->historyEntry],
        ])->save();
    }

    /**
     * Riwayat pengingat dan eskalasi tenggat revisi, terbaru dulu (F09.4).
     *
     * @return list<array{id: int, type: string, recipient: string, sent: bool, sentAt: CarbonImmutable}>
     */
    public function notifications(Revision $revision): array
    {
        $rows = $revision->notifications()->orderByDesc('id')->get();
        $names = User::query()->whereIn('id', $rows->pluck('recipient_id'))->pluck('name', 'id');

        return $rows->map(fn ($row): array => [
            'id' => $row->id,
            'type' => $row->type->label(),
            'recipient' => (string) ($names[$row->recipient_id] ?? '—'),
            'sent' => $row->status === RevisionNotificationStatus::Sent,
            'sentAt' => CarbonImmutable::instance($row->sent_at),
        ])->all();
    }

    /** Demo lokal: kosongkan kiriman dan keputusan, buka lagi dengan tenggat 3 hari. */
    public function resetDemo(Revision $revision): void
    {
        DB::transaction(function () use ($revision): void {
            $revision->submissions()->each(function (RevisionSubmission $submission): void {
                $submission->responses()->delete();
                $submission->approvals()->delete();
                $submission->delete();
            });

            $revision->forceFill([
                'status' => RevisionStatus::InProgress,
                'completed_at' => null,
                'decision_history' => [],
                'due_date' => now()->addDays(3)->toDateString(),
                'due_set_by' => $revision->due_set_by ?? $revision->assessmentResult->decided_by,
                'due_set_at' => now(),
            ])->save();
        });
    }

    /** Demo lokal: kembalikan ke keadaan tenggat belum ditetapkan (F09.4). */
    public function clearDueDate(Revision $revision): void
    {
        $revision->forceFill(['due_date' => null, 'due_set_by' => null, 'due_set_at' => null])->save();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private function fileNames(array $ids): array
    {
        return DB::table('files')->whereIn('id', $ids)->pluck('original_name', 'id')->all();
    }
}
