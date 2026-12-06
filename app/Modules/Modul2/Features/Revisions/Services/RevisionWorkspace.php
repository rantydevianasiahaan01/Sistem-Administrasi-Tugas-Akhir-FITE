<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet as FeedbackSheetData;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use App\Modules\Modul2\Features\Assessment\Models\FeedbackSheet;
use App\Modules\Modul2\Features\Assessment\Models\MinutesSubmission;
use App\Modules\Modul2\Features\Revisions\Data\RevisionResponse;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionSubmissionRecord;
use App\Modules\Modul2\Features\Revisions\Data\RevisionSubmissionResult;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Models\RevisionSubmission;
use Carbon\CarbonImmutable;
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

    /** Revisi terbaru milik kelompok, atau null bila belum ada keputusan yang membuka revisi. */
    public function find(int $groupId): ?Revision
    {
        return Revision::query()->where('ta_group_id', $groupId)->latest('id')->first();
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
