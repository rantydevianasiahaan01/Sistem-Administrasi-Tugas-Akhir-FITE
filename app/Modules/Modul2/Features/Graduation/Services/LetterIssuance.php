<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileMetadata;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Graduation\Data\ArtifactStatus;
use App\Modules\Modul2\Features\Graduation\Data\LetterGroup;
use App\Modules\Modul2\Features\Graduation\Data\LetterRow;
use App\Modules\Modul2\Features\Graduation\Models\FinalArtifact;
use App\Modules\Modul2\Features\Graduation\Models\GraduationLetter;
use App\Modules\Modul2\Features\Graduation\Models\RepositoryEntry;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Penerbitan STMS dan SKL oleh BAAF (Kelulusan › Penerbitan Surat, F11.3–F11.5, lintas seluruh prodi FITE).
 *
 * Surat dibuat, diberi nomor, dan ditandatangani di luar sistem; BAAF mengunggah PDF final per mahasiswa
 * lalu menekan Kirim.
 * - Unggah  : berkas disimpan lewat FileStorageService (PDF, maks 5 MB) sebagai rangkaian "<NIM>_Umum_surat_<jenis>"
 *             pada kelompok mahasiswa; status "Siap dikirim". Ganti = unggah versi baru, yang terbaru dipakai.
 * - Kirim   : baris graduation_letters dibuat (surat terbit); sejak itu menu Kelulusan & Surat mahasiswa terbuka.
 *             STMS memakai assessment_result Sidang TA-II, SKL memakai final_grade TA-II mahasiswa (kontrak skema M11).
 * - Selesai : bila seluruh STMS dan SKL anggota terkirim, SKL kelompok ditandai is_yudisium_ready ("Siap yudisium")
 *             dan judul serta abstrak dicatat ke repository_entries (Repositori TA, F11.5).
 *
 * graduation_letters tidak punya kolom status kirim, sehingga baris hanya dibuat saat Kirim; berkas yang belum
 * dikirim cukup tersimpan sebagai berkas kelompok. Nomor surat (mis. 112/STMS/FITE/VII/2027) diberikan berurutan
 * per jenis dan tahun: nomor terakhir yang terbit ditambah urutan unggahan pertama berkas yang belum dikirim.
 */
final class LetterIssuance
{
    public const MAX_SIZE_MB = 5;

    /** Nama kegiatan pada kolom Kegiatan. */
    public const ACTIVITY = 'STMS & SKL';

    /** Huruf nilai minimal BC (urut dari tertinggi). */
    public const PASSING_LETTERS = ['A', 'AB', 'B', 'BC'];

    private const CODES = [GraduationLetter::TYPE_STMS => 'STMS', GraduationLetter::TYPE_SKL => 'SKL-TA'];

    /** @var array<int, array{id: int, outcome: AssessmentOutcome, revisionDone: bool}>|null hasil Sidang TA-II lulus per kelompok */
    private ?array $results = null;

    /** @var array<string, list<array{groupId: int, nim: string, firstId: int, firstAt: CarbonImmutable, latest: object}>> */
    private array $drafts = [];

    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly GroupProfile $profile,
        private readonly NotificationService $notifications,
    ) {}

    /** @throws NotAuthorizedException bila bukan akun BAAF aktif */
    public function authorize(?User $user): void
    {
        $type = $user?->account_type;
        $type = is_string($type) ? AccountType::tryFrom($type) : $type;

        if ($user === null || ! $user->is_active || $type !== AccountType::Baaf) {
            throw NotAuthorizedException::for('menerbitkan surat kelulusan');
        }
    }

    /** @return list<LetterGroup> kelompok yang sudah menyelesaikan Sidang TA-II dan suratnya belum terkirim semua */
    public function queue(User $user): array
    {
        $this->authorize($user);

        return array_values(array_filter($this->groups(), static fn (LetterGroup $g): bool => ! $g->complete()));
    }

    /** @return list<LetterGroup> kelompok yang seluruh STMS dan SKL-nya sudah terkirim, terbaru lebih dulu */
    public function history(User $user): array
    {
        $this->authorize($user);

        $done = array_values(array_filter($this->groups(), static fn (LetterGroup $g): bool => $g->complete()));
        usort($done, static fn (LetterGroup $a, LetterGroup $b): int => $b->completedAt <=> $a->completedAt);

        return $done;
    }

    /** Lencana menu: jumlah jenis surat (STMS/SKL) per kelompok yang masih punya surat belum terkirim. */
    public function pendingCount(): int
    {
        try {
            return array_sum(array_map(static fn (LetterGroup $g): int => $g->complete() ? 0 : $g->pendingTypes(), $this->groups()));
        } catch (Throwable) {
            return 0;
        }
    }

    /** Rincian "Pratinjau"; null bila kelompok belum menyelesaikan Sidang TA-II. */
    public function detail(User $user, int $groupId): ?LetterGroup
    {
        $this->authorize($user);
        $this->gate->summary($groupId); // ResourceNotFoundException bila kelompok tidak ada

        return $this->groups([$groupId])[0] ?? null;
    }

    /**
     * Unggah berkas final STMS/SKL satu mahasiswa (atau ganti berkas yang belum dikirim).
     *
     * @throws RuleViolationException bila syarat belum terpenuhi atau surat sudah terkirim
     */
    public function upload(User $user, int $groupId, int $studentId, string $type, UploadedFile $file): FileMetadata
    {
        [$group, $row] = $this->editable($user, $groupId, $studentId, $type);

        $metadata = DB::transaction(fn (): FileMetadata => app(FileStorageService::class)->store($file, new FileStoreRequest(
            uploadedBy: (int) $user->id,
            kind: 'surat_'.$type,
            rule: FileRule::pdfOnly(self::MAX_SIZE_MB),
            groupId: $group->groupId,
            ownerUserId: $row->studentId,
        )));

        $this->forget();

        return $metadata;
    }

    /**
     * Kirim surat yang sudah diunggah ke mahasiswa: surat terbit (graduation_letters) dan menu mahasiswa terbuka.
     *
     * @return bool true bila setelah pengiriman ini kelompok siap yudisium
     */
    public function send(User $user, int $groupId, int $studentId, string $type): bool
    {
        [$group, $row] = $this->editable($user, $groupId, $studentId, $type);

        if ($row->state !== LetterRow::DRAFT || $row->fileId === null) {
            throw RuleViolationException::because([new Reason('letter_not_uploaded', 'Unggah berkas surat sebelum mengirimkannya.')]);
        }

        $link = $type === GraduationLetter::TYPE_STMS
            ? ['assessment_result_id' => $this->results()[$groupId]['id']]
            : ['final_grade_id' => $this->ta2GradeId($groupId, $studentId)];

        DB::transaction(function () use ($user, $group, $row, $type, $link): void {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['modul2.graduation_letters.'.$type]);

            GraduationLetter::query()->create([
                'ta_group_id' => $group->groupId,
                'student_id' => $row->studentId,
                'type' => $type,
                'letter_number' => $this->freeNumber((string) $row->number),
                'file_id' => $row->fileId,
                'is_yudisium_ready' => false,
                'issued_by' => (int) $user->id,
                'issued_on' => now('Asia/Jakarta')->toDateString(),
            ] + $link);
        });

        $this->forget();
        $this->notifyStudent($row, $group);

        $after = $this->groups([$groupId])[0] ?? null;
        if ($after === null || ! $after->complete()) {
            return false;
        }

        $this->finalize($after);

        return true;
    }

    /** URL pratinjau bertanda tangan untuk berkas surat (tombol Lihat). */
    public function viewUrl(int $fileId, User $user): ?string
    {
        try {
            return app(FileAccessService::class)->previewUrl($fileId, (int) $user->id)->url;
        } catch (Throwable) {
            return null;
        }
    }

    /** Lupakan memo (setelah data berubah atau untuk simulasi). */
    public function forget(): void
    {
        $this->results = null;
        $this->drafts = [];
    }

    /** Siap yudisium: tandai SKL kelompok dan catat judul & abstrak ke repository_entries (F11.5). */
    private function finalize(LetterGroup $group): void
    {
        $summary = $this->gate->summary($group->groupId);

        DB::transaction(function () use ($group, $summary): void {
            GraduationLetter::query()->where('ta_group_id', $group->groupId)->where('type', GraduationLetter::TYPE_SKL)
                ->update(['is_yudisium_ready' => true]);

            RepositoryEntry::query()->firstOrCreate(['ta_group_id' => $group->groupId], [
                'title' => mb_substr($group->title, 0, 300),
                'abstract' => $this->profile->abstract($summary),
                'year' => (int) now('Asia/Jakarta')->year,
                'is_published' => false,
            ]);
        });

        try {
            $this->notifications->notifyGroup($group->groupId, [GroupRole::Member], new NotificationData(
                type: 'graduation_ready', title: 'Siap yudisium',
                body: "Seluruh STMS dan SKL kelompok {$group->groupCode} sudah terkirim. Anda ditandai siap yudisium.",
                routeName: 'm2.graduation.mine', groupId: $group->groupId, dedupeKey: 'graduation_ready:'.$group->groupId,
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * @return array{0: LetterGroup, 1: LetterRow}
     *
     * @throws RuleViolationException
     */
    private function editable(User $user, int $groupId, int $studentId, string $type): array
    {
        $this->authorize($user);

        if (! isset(self::CODES[$type])) {
            throw RuleViolationException::because([new Reason('letter_type_unknown', 'Jenis surat tidak dikenal.')]);
        }

        $group = $this->detail($user, $groupId)
            ?? throw RuleViolationException::because([new Reason('letter_group_not_ready', 'Kelompok ini belum menyelesaikan Sidang TA-II.')]);
        $row = $group->row($type, $studentId)
            ?? throw RuleViolationException::because([new Reason('letter_not_member', 'Mahasiswa bukan anggota kelompok ini.')]);

        if (! $group->allows($type)) {
            throw RuleViolationException::because([new Reason('letter_requirements', $type === GraduationLetter::TYPE_STMS
                ? 'STMS baru dapat diterbitkan setelah hasil Sidang TA-II minimal Lulus Dengan Perbaikan dan revisinya disetujui.'
                : 'SKL baru dapat diterbitkan setelah seluruh syarat penerbitan terpenuhi.')]);
        }

        if ($row->state === LetterRow::SENT) {
            throw RuleViolationException::because([new Reason('letter_already_sent', 'Surat ini sudah terkirim ke mahasiswa.')]);
        }

        return [$group, $row];
    }

    /**
     * @param  list<int>|null  $groupIds
     * @return list<LetterGroup>
     */
    private function groups(?array $groupIds = null): array
    {
        $results = $this->results();
        $ids = $groupIds === null ? array_keys($results) : array_values(array_intersect($groupIds, array_keys($results)));
        $groups = [];

        foreach ($ids as $groupId) {
            try {
                $groups[] = $this->build($this->gate->summary($groupId), $results[$groupId]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $groups;
    }

    /** @param  array{id: int, outcome: AssessmentOutcome, revisionDone: bool}  $result */
    private function build(GroupSummary $summary, array $result): LetterGroup
    {
        $members = $this->profile->members($summary);
        $memberIds = array_map(static fn (array $m): int => $m['id'], $members);
        $letters = DB::table('graduation_letters as gl')->leftJoin('files as f', 'f.id', '=', 'gl.file_id')
            ->where('gl.ta_group_id', $summary->id)
            ->get(['gl.student_id', 'gl.type', 'gl.letter_number', 'gl.file_id', 'gl.created_at', 'f.original_name', 'f.size']);

        $rows = [];
        foreach (array_keys(self::CODES) as $type) {
            foreach ($members as $member) {
                $rows[$type][] = $this->row($summary->id, $member, $type, $letters);
            }
        }

        $artifacts = FinalArtifact::query()->where('ta_group_id', $summary->id)->get();
        $completedAt = $letters->max('created_at');

        return new LetterGroup(
            groupId: $summary->id,
            groupCode: $summary->officialCode,
            studyProgramCode: $this->profile->programCode($summary),
            title: $this->profile->title($summary),
            field: $this->profile->field($summary->id),
            members: $members,
            memberNames: array_values(array_map(static fn (array $m): string => $m['name'], $members)),
            primarySupervisor: $this->profile->lecturerName($summary, GroupRole::PrimarySupervisor) ?? '—',
            secondarySupervisor: $this->profile->lecturerName($summary, GroupRole::SecondarySupervisor),
            results: array_map(static fn (array $m): array => ['name' => explode(' ', trim($m['name']))[0], 'label' => $result['outcome']->label()], $members),
            resultOk: $result['outcome'] === AssessmentOutcome::PassedWithoutRevision || $result['revisionDone'],
            artifactsOk: $artifacts->isNotEmpty() && $artifacts->every(static fn (FinalArtifact $a): bool => $a->presentStatus() === ArtifactStatus::AcceptedByBaaf),
            gradesOk: $memberIds !== [] && $this->gradesOk($summary->id, $memberIds),
            stms: $rows[GraduationLetter::TYPE_STMS] ?? [],
            skl: $rows[GraduationLetter::TYPE_SKL] ?? [],
            completedAt: $completedAt === null ? null : CarbonImmutable::parse((string) $completedAt),
        );
    }

    /**
     * @param  array{id: int, name: string, nim: string}  $member
     * @param  iterable<object>  $letters
     */
    private function row(int $groupId, array $member, string $type, iterable $letters): LetterRow
    {
        foreach ($letters as $letter) {
            if ((int) $letter->student_id === $member['id'] && $letter->type === $type) {
                return new LetterRow($member['id'], $member['name'], $member['nim'], $type, LetterRow::SENT,
                    (string) $letter->letter_number, (int) $letter->file_id, $letter->original_name, (int) $letter->size,
                    CarbonImmutable::parse((string) $letter->created_at));
            }
        }

        $nim = self::nimSlug($member['nim']);
        foreach ($this->draftSeries($type) as $draft) {
            if ($draft['groupId'] === $groupId && $draft['nim'] === $nim) {
                $latest = $draft['latest'];

                return new LetterRow($member['id'], $member['name'], $member['nim'], $type, LetterRow::DRAFT,
                    $this->draftNumber($type, $draft), (int) $latest->id, (string) $latest->original_name, (int) $latest->size,
                    CarbonImmutable::parse((string) $latest->uploaded_at));
            }
        }

        return new LetterRow($member['id'], $member['name'], $member['nim'], $type, LetterRow::NONE);
    }

    /**
     * Hasil Sidang TA-II terakhir yang lulus per kelompok (kelompok yang sudah menyelesaikan Sidang TA-II).
     *
     * @return array<int, array{id: int, outcome: AssessmentOutcome, revisionDone: bool}>
     */
    private function results(): array
    {
        if ($this->results !== null) {
            return $this->results;
        }

        $rows = DB::table('assessment_results as r')
            ->join('assessment_schedules as s', 's.id', '=', 'r.assessment_schedule_id')
            ->join('assessment_submissions as sub', 'sub.id', '=', 's.assessment_submission_id')
            ->join('ta_groups as g', 'g.id', '=', 'sub.ta_group_id')
            ->join('stages as st', 'st.id', '=', 'sub.stage_id')
            ->where('st.phase', 'ta_2')
            ->orderBy('r.decided_at')->orderBy('r.id')
            ->get(['r.id', 'r.outcome', 'sub.ta_group_id', 'sub.stage_id', 'g.study_program_id', 'g.academic_period_id']);

        $latest = [];
        $stageIds = [];
        foreach ($rows as $row) {
            $key = $row->study_program_id.':'.$row->academic_period_id;
            $stageIds[$key] ??= $this->sidangStageId((int) $row->study_program_id, (int) $row->academic_period_id);
            if ((int) $row->stage_id === $stageIds[$key]) {
                $latest[(int) $row->ta_group_id] = $row;
            }
        }

        $results = [];
        foreach ($latest as $groupId => $row) {
            $outcome = AssessmentOutcome::tryFrom((string) $row->outcome);
            if ($outcome === null || ! $outcome->isPassed()) {
                continue;
            }
            $results[$groupId] = [
                'id' => (int) $row->id,
                'outcome' => $outcome,
                'revisionDone' => DB::table('revisions')->where('assessment_result_id', $row->id)->where('status', 'completed')->exists(),
            ];
        }

        ksort($results);

        return $this->results = $results;
    }

    /** Tahap Sidang TA-II prodi/periode: menurut nama, lalu tahap TA-II (selain Artefak Akhir) dengan urutan terakhir. */
    private function sidangStageId(int $programId, int $periodId): ?int
    {
        $stages = DB::table('stages')->where('study_program_id', $programId)->where('academic_period_id', $periodId)->whereNull('parent_stage_id')
            ->orderByDesc('order')->get(['id', 'name', 'phase']);

        foreach ($stages as $stage) {
            $name = (string) preg_replace('/[\s-]+/', ' ', mb_strtolower(trim((string) $stage->name)));
            if (in_array($name, ['sidang ta ii', 'sidang ta 2'], true)) {
                return (int) $stage->id;
            }
        }

        foreach ($stages as $stage) {
            if ($stage->phase === 'ta_2' && mb_strtolower(trim((string) $stage->name)) !== mb_strtolower(ArtifactChecklistReader::STAGE_NAME)) {
                return (int) $stage->id;
            }
        }

        return null;
    }

    /** @param  list<int>  $memberIds */
    private function gradesOk(int $groupId, array $memberIds): bool
    {
        $grades = DB::table('final_grades')->where('ta_group_id', $groupId)->whereIn('student_id', $memberIds)
            ->get(['student_id', 'phase', 'letter', 'status'])->groupBy('student_id');

        foreach ($memberIds as $id) {
            $mine = $grades->get($id, collect());
            if (! $mine->contains('phase', 'ta_2')) {
                return false;
            }
            foreach ($mine as $grade) {
                if (! in_array($grade->status, ['finalized', 'published'], true) || ! in_array(strtoupper((string) $grade->letter), self::PASSING_LETTERS, true)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function ta2GradeId(int $groupId, int $studentId): int
    {
        $id = DB::table('final_grades')->where('ta_group_id', $groupId)->where('student_id', $studentId)->where('phase', 'ta_2')
            ->whereIn('status', ['finalized', 'published'])->value('id');

        return $id !== null ? (int) $id
            : throw RuleViolationException::because([new Reason('letter_grade_missing', 'Nilai akhir TA-II mahasiswa belum final.')]);
    }

    /**
     * Berkas surat yang sudah diunggah BAAF tetapi belum dikirim, per rangkaian "<NIM>_Umum_surat_<jenis>" kelompok.
     *
     * @return list<array{groupId: int, nim: string, firstId: int, firstAt: CarbonImmutable, latest: object}> urut unggahan pertama
     */
    private function draftSeries(string $type): array
    {
        if (isset($this->drafts[$type])) {
            return $this->drafts[$type];
        }

        $marker = '_Umum_surat_'.$type;
        $files = DB::table('files')->whereNotNull('ta_group_id')
            ->where('stored_name', 'like', '%'.str_replace('_', '\\_', $marker).'\\_v%')
            ->whereIn('uploaded_by', DB::table('users')->where('account_type', AccountType::Baaf->value)->select('id'))
            ->orderBy('id')
            ->get(['id', 'ta_group_id', 'stored_name', 'original_name', 'size', 'uploaded_at', 'is_active']);
        $sentFileIds = DB::table('graduation_letters')->whereIn('file_id', $files->pluck('id')->all() ?: [0])->pluck('file_id')
            ->map(static fn ($id): int => (int) $id)->flip()->all();

        $series = [];
        foreach ($files as $file) {
            $name = (string) preg_replace('/_v\d+\.[A-Za-z0-9]+$/', '', (string) $file->stored_name);
            if (! str_ends_with($name, $marker)) {
                continue;
            }
            $key = $file->ta_group_id.'|'.$name;
            $series[$key] ??= ['groupId' => (int) $file->ta_group_id, 'nim' => substr($name, 0, -strlen($marker)), 'firstId' => null,
                'firstAt' => null, 'latest' => null, 'sent' => false];

            if (! $file->is_active) {
                // Berkas nonaktif memutus rangkaian: unggahan berikutnya dihitung sebagai unggahan pertama baru.
                $series[$key] = ['firstId' => null, 'firstAt' => null, 'latest' => null] + $series[$key];

                continue;
            }

            if ($series[$key]['firstId'] === null) {
                $series[$key]['firstId'] = (int) $file->id;
                $series[$key]['firstAt'] = CarbonImmutable::parse((string) $file->uploaded_at);
            }
            $series[$key]['latest'] = $file;
            $series[$key]['sent'] = $series[$key]['sent'] || isset($sentFileIds[(int) $file->id]);
        }

        $drafts = array_values(array_map(
            static fn (array $s): array => array_diff_key($s, ['sent' => true]),
            array_filter($series, static fn (array $s): bool => $s['latest'] !== null && ! $s['sent']),
        ));
        usort($drafts, static fn (array $a, array $b): int => $a['firstId'] <=> $b['firstId']);

        return $this->drafts[$type] = $drafts;
    }

    /**
     * Nomor surat berkas yang belum dikirim: nomor terakhir yang terbit (jenis & tahun yang sama) ditambah urutan
     * unggahan pertamanya di antara berkas belum terkirim, mis. "112/STMS/FITE/VII/2027".
     *
     * @param  array{groupId: int, nim: string, firstId: int, firstAt: CarbonImmutable, latest: object}  $draft
     */
    private function draftNumber(string $type, array $draft): string
    {
        $at = $draft['firstAt']->setTimezone('Asia/Jakarta');
        $year = $at->year;
        $rank = 0;

        foreach ($this->draftSeries($type) as $other) {
            if ($other['firstAt']->setTimezone('Asia/Jakarta')->year === $year && $other['firstId'] <= $draft['firstId']) {
                $rank++;
            }
        }

        return $this->format($type, $this->lastSequence($type, $year) + max(1, $rank), $at->month, $year);
    }

    private function lastSequence(string $type, int $year): int
    {
        $code = self::CODES[$type];

        return (int) DB::table('graduation_letters')->where('type', $type)->where('letter_number', 'like', "%/$code/FITE/%/$year")
            ->pluck('letter_number')
            ->map(static fn (string $n): int => (int) strtok($n, '/'))
            ->max();
    }

    /** Nomor yang belum dipakai: naikkan urutan bila nomor usulan sudah terpakai surat lain. */
    private function freeNumber(string $number): string
    {
        while (DB::table('graduation_letters')->where('letter_number', $number)->exists()) {
            $parts = explode('/', $number);
            $parts[0] = (string) ((int) $parts[0] + 1);
            $number = implode('/', $parts);
        }

        return $number;
    }

    private function format(string $type, int $sequence, int $month, int $year): string
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'][$month - 1];

        return $sequence.'/'.self::CODES[$type]."/FITE/$roman/$year";
    }

    /** NIM sebagaimana dipakai FileStorageService pada nama berkas internal. */
    public static function nimSlug(string $nim): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9.-]+/', '-', $nim), '-');
    }

    private function notifyStudent(LetterRow $row, LetterGroup $group): void
    {
        $label = $row->type === GraduationLetter::TYPE_STMS ? 'STMS' : 'SKL';

        try {
            $this->notifications->notify($row->studentId, new NotificationData(
                type: 'graduation_letter_sent', title: "$label diterbitkan",
                body: "$label Anda ({$group->groupCode}) sudah diterbitkan BAAF. Buka menu Kelulusan & Surat untuk melihat PDF-nya.",
                routeName: 'm2.graduation.mine', groupId: $group->groupId, dedupeKey: "graduation_letter_sent:{$row->type}:{$row->studentId}",
            ));
        } catch (Throwable $e) {
            report($e); // notifikasi tidak boleh menggagalkan penerbitan surat
        }
    }
}
