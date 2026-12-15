<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul2\Features\Graduation\Models\FinalArtifact;
use App\Modules\Modul2\Features\Graduation\Models\GraduationLetter;
use App\Modules\Modul2\Features\Graduation\Models\RepositoryEntry;
use Database\Seeders\Modul2GraduationDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Data demo halaman Kelulusan BAAF untuk ?simulasi= (HANYA local/testing; di lingkungan lain tidak berbuat apa pun).
 *
 * Kelompok contoh: TAIF-1 (bila ada) atau kelompok pertama yang punya anggota dan Pembimbing 1. Keadaan dibangun
 * lewat layanan asli (ArtifactWorkspace, LetterIssuance), jadi yang tampil di peramban sama dengan alur sungguhan.
 */
final class GraduationDemo
{
    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly ArtifactWorkspace $workspace,
    ) {}

    /** Kelompok contoh; null bila tidak ada kelompok yang layak. */
    public function group(): ?GroupSummary
    {
        if (! ArtifactSamples::allowed()) {
            return null;
        }

        $ids = DB::table('ta_groups as g')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('group_members as m')->whereColumn('m.ta_group_id', 'g.id')->where('m.is_active', true))
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('group_lecturers as l')->whereColumn('l.ta_group_id', 'g.id')
                ->where('l.role', 'supervisor_1')->where('l.is_active', true))
            ->orderByRaw("CASE WHEN g.official_code = 'TAIF-1' THEN 0 ELSE 1 END")->orderBy('g.id')
            ->limit(1)->pluck('g.id');

        try {
            return $ids->isEmpty() ? null : $this->gate->summary((int) $ids->first());
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Artefak akhir kelompok diisi contoh, dikirim mahasiswa, lalu disetujui Pembimbing 1: menunggu verifikasi BAAF.
     * Artefak lama kelompok dihapus agar antrean dan riwayat bersih.
     */
    public function artifactsAwaitingBaaf(GroupSummary $group): void
    {
        if (! ArtifactSamples::allowed()) {
            return;
        }

        $studentId = $group->members[0]->studentId ?? null;
        if ($studentId === null) {
            return;
        }

        Modul2GraduationDemoSeeder::checklist($group->studyProgramId, $group->periodId);
        $items = $this->workspace->items($group);
        $supervisor = $this->supervisorId($group->id) ?? $studentId;

        DB::transaction(function () use ($group, $studentId, $items, $supervisor): void {
            FinalArtifact::query()->where('ta_group_id', $group->id)->delete();

            foreach ($items as $item) {
                $content = ArtifactSamples::content($item, $group->officialCode);

                if ($item->isLink()) {
                    $this->workspace->saveLink($group, $studentId, $item, $content);

                    continue;
                }

                $file = app(FileStorageService::class)->store(ArtifactSamples::file($content), new FileStoreRequest(
                    uploadedBy: $studentId, kind: 'artefak_akhir', rule: new FileRule($item->fileFormats(), $item->maxSizeMb),
                    groupId: $group->id, ownerUserId: $studentId,
                ));
                $this->workspace->saveFile($group, $studentId, $item, $file->id);
            }

            $this->workspace->submit($group, $studentId, $items);

            foreach (FinalArtifact::query()->where('ta_group_id', $group->id)->get() as $artifact) {
                $this->workspace->approve($artifact, $supervisor);
            }
        });
    }

    /**
     * Kelompok siap diterbitkan suratnya: Sidang TA-II "Lulus Dengan Perbaikan" dengan revisi disetujui, artefak akhir
     * diterima BAAF, dan nilai akhir TA-I/TA-II tiap anggota dipublikasikan minimal BC. Surat lama kelompok direset.
     */
    public function lettersReady(GroupSummary $group, User $baaf): void
    {
        if (! ArtifactSamples::allowed()) {
            return;
        }

        $this->artifactsAwaitingBaaf($group);
        $supervisor = $this->supervisorId($group->id) ?? (int) $baaf->id;

        DB::transaction(function () use ($group, $baaf, $supervisor): void {
            foreach (FinalArtifact::query()->where('ta_group_id', $group->id)->get() as $artifact) {
                $this->workspace->acceptByBaaf($artifact, (int) $baaf->id);
            }

            $this->sidangResult($group, $supervisor);
            $this->grades($group, $supervisor);
            $this->resetLetters($group->id);
        });
    }

    /** Berkas PDF contoh surat, mis. "STMS_11s22001.pdf". */
    public static function sampleLetter(string $type, string $nim): UploadedFile
    {
        return ArtifactSamples::file(self::sampleLetterName($type, $nim));
    }

    public static function sampleLetterName(string $type, string $nim): string
    {
        return ($type === GraduationLetter::TYPE_SKL ? 'SKL_' : 'STMS_').$nim.'.pdf';
    }

    private function sidangResult(GroupSummary $group, int $decidedBy): void
    {
        $stageId = DB::table('stages')->where('study_program_id', $group->studyProgramId)->where('academic_period_id', $group->periodId)
            ->whereRaw("regexp_replace(lower(name), '[\\s-]+', ' ', 'g') in ('sidang ta ii', 'sidang ta 2')")->value('id');

        if ($stageId === null) {
            $order = (int) DB::table('stages')->where('study_program_id', $group->studyProgramId)->where('academic_period_id', $group->periodId)->max('order') + 1;
            $stageId = DB::table('stages')->insertGetId([
                'study_program_id' => $group->studyProgramId, 'academic_period_id' => $group->periodId, 'name' => 'Sidang TA-II',
                'order' => $order, 'phase' => 'ta_2', 'mode' => 'timeline_only', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $studentId = $group->members[0]->studentId;
        $submissionId = DB::table('assessment_submissions')->where('ta_group_id', $group->id)->where('stage_id', $stageId)
            ->where('status', '<>', 'retake_required')->value('id');
        $submissionId ??= DB::table('assessment_submissions')->insertGetId([
            'ta_group_id' => $group->id, 'stage_id' => $stageId, 'attempt_no' => 1 + (int) DB::table('assessment_submissions')
                ->where('ta_group_id', $group->id)->where('stage_id', $stageId)->max('attempt_no'),
            'status' => 'completed', 'submitted_by' => $studentId, 'submitted_at' => now()->subDays(20), 'completed_at' => now()->subDays(10),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $scheduleId = DB::table('assessment_schedules')->where('assessment_submission_id', $submissionId)->value('id');
        $scheduleId ??= DB::table('assessment_schedules')->insertGetId([
            'assessment_submission_id' => $submissionId, 'exam_date' => now()->subDays(10)->toDateString(), 'start_time' => '09:00', 'end_time' => '11:00',
            'time_set_by' => $decidedBy, 'time_set_at' => now()->subDays(15), 'meeting_url' => 'https://zoom.us/j/sita-demo',
            'venue_set_by' => $decidedBy, 'venue_set_at' => now()->subDays(14), 'status' => 'published', 'published_by' => $decidedBy,
            'published_at' => now()->subDays(14), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $resultId = DB::table('assessment_results')->where('assessment_schedule_id', $scheduleId)->value('id');
        if ($resultId === null) {
            // Keputusan hasil sidang lahir dari berita acara (ERD 2.1 F08.6): minutes_submissions → assessment_results.
            $number = 'BA-DEMO-'.$scheduleId;
            $file = app(FileStorageService::class)->store(ArtifactSamples::file('Berita_Acara_'.$group->officialCode.'.pdf'), new FileStoreRequest(
                uploadedBy: $decidedBy, kind: 'berita_acara', rule: FileRule::pdfOnly(), groupId: $group->id,
            ));
            $minutesId = DB::table('minutes_submissions')->insertGetId([
                'assessment_schedule_id' => $scheduleId, 'version' => 1, 'minutes_number' => $number, 'outcome' => 'passed_with_revision',
                'file_id' => $file->id, 'submitted_by' => $decidedBy, 'submitted_at' => now()->subDays(10), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $resultId = DB::table('assessment_results')->insertGetId([
                'assessment_schedule_id' => $scheduleId, 'outcome' => 'passed_with_revision', 'minutes_number' => $number,
                'minutes_submission_id' => $minutesId, 'decided_by' => $decidedBy, 'decided_at' => now()->subDays(10),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            DB::table('assessment_results')->where('id', $resultId)->update(['outcome' => 'passed_with_revision', 'updated_at' => now()]);
        }

        DB::table('revisions')->updateOrInsert(['assessment_result_id' => $resultId], [
            'ta_group_id' => $group->id, 'due_date' => now()->toDateString(), 'due_set_by' => $decidedBy, 'due_set_at' => now()->subDays(9),
            'status' => 'completed', 'completed_at' => now()->subDays(2), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function grades(GroupSummary $group, int $finalizedBy): void
    {
        foreach ($group->members as $member) {
            foreach (['ta_1', 'ta_2'] as $phase) {
                DB::table('final_grades')->updateOrInsert(['student_id' => $member->studentId, 'phase' => $phase], [
                    'ta_group_id' => $group->id, 'academic_period_id' => $group->periodId, 'final_score' => 85, 'letter' => 'A',
                    'status' => 'published', 'finalized_by' => $finalizedBy, 'finalized_at' => now()->subDay(), 'published_at' => now()->subDay(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    /** Hapus surat, arsip, dan berkas surat yang belum dikirim milik kelompok. */
    private function resetLetters(int $groupId): void
    {
        GraduationLetter::query()->where('ta_group_id', $groupId)->delete();
        RepositoryEntry::query()->where('ta_group_id', $groupId)->delete();
        DB::table('files')->where('ta_group_id', $groupId)->where('stored_name', 'like', '%\\_Umum\\_surat\\_%')->update(['is_active' => false]);
    }

    private function supervisorId(int $groupId): ?int
    {
        $id = DB::table('group_lecturers')->where('ta_group_id', $groupId)->where('role', 'supervisor_1')->where('is_active', true)->value('lecturer_id');

        return $id === null ? null : (int) $id;
    }
}
