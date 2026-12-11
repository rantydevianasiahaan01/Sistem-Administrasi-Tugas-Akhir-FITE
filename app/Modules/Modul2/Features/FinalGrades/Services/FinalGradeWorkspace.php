<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Services;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\GradeBand;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Modules\Modul2\Features\Assessment\Services\ScoreRecapWorkspace;
use App\Modules\Modul2\Features\FinalGrades\Data\AdministrationScoreEntry;
use App\Modules\Modul2\Features\FinalGrades\Data\FinalGradeComponentInput;
use App\Modules\Modul2\Features\FinalGrades\Data\PhaseCode;
use App\Modules\Modul2\Features\FinalGrades\Models\AdministrationScore;
use App\Modules\Modul2\Features\FinalGrades\Models\FinalGrade;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membaca dan menyimpan data halaman Nilai Akhir Koordinator TA (M10) dari PostgreSQL.
 * F10.1: daftar kelompok beserta kemajuan asesmennya dan nilai administrasi per mahasiswa untuk setiap fase.
 * F10.2 dan F10.3: rekap nilai akhir per fase sesuai bobot konfigurasi prodi beserta nilai hurufnya, disimpan sebagai draf di final_grades.
 * F10.4: finalisasi (mengunci nilai akhir) dan publikasi ke mahasiswa, serta nilai terbit untuk halaman mahasiswa.
 * Aturan ada di AdministrationScoreService, FinalGradePublicationService, FinalGradeCalculator, dan GradeConverterService; kelas ini hanya memuat data dan menyimpan hasilnya.
 */
final class FinalGradeWorkspace
{
    /** Nama pendek kegiatan asesmen pada kolom "Kemajuan asesmen". */
    private const SHORT_NAMES = [
        'Seminar Proposal' => 'Sempro',
        'Sidang TA-I' => 'TA-I',
        'Seminar Hasil' => 'Sem. Hasil',
        'Sidang TA-II' => 'TA-II',
    ];

    /** Keterangan posisi kelompok menurut status pengajuan seminar/sidang (assessment_submissions.status). */
    private const SUBMISSION_LABELS = [
        'submitted' => 'Diajukan',
        'gate_failed' => 'Belum siap maju',
        'gate_passed' => 'Menunggu Pembimbing',
        'supervisor_approved' => 'Menunggu Approval Koordinator',
        'ready_to_schedule' => 'Menunggu jadwal',
        'rejected' => 'Ditolak',
        'scheduled' => 'Terjadwal',
        'completed' => 'Menunggu keputusan',
        'retake_required' => 'Mengulang',
    ];

    public function __construct(
        private readonly GroupAccessGate $gate,
        private readonly PeriodReader $periods,
        private readonly ScoreRecapWorkspace $recaps,
        private readonly FinalGradeCalculator $calculator,
        private readonly GradeConverterService $converter,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Kelompok TA prodi pada periode aktif beserta kemajuan dan status nilainya.
     *
     * @return list<array<string, mixed>>
     */
    public function groups(int $studyProgramId): array
    {
        $period = $this->periods->activePeriod($studyProgramId);

        return DB::table('ta_groups')->where('study_program_id', $studyProgramId)->whereNotNull('official_code')
            ->when($period !== null, fn ($q) => $q->where('academic_period_id', $period->id))
            ->orderBy('id')->get(['id', 'official_code', 'study_program_id', 'academic_period_id'])
            ->map(function (object $row): array {
                $group = $this->overview($row);

                return $group['administrationFilled'] ? $this->withRecap($group) : $group;
            })->all();
    }

    /**
     * Satu kelompok menurut kode resminya (mis. TAIF-1) pada prodi Koordinator; null bila tidak ada.
     *
     * @return array<string, mixed>|null
     */
    public function group(int $studyProgramId, string $code): ?array
    {
        $row = DB::table('ta_groups')->where('study_program_id', $studyProgramId)->whereRaw('upper(official_code) = ?', [mb_strtoupper(trim($code))])
            ->orderByDesc('id')->first(['id', 'official_code', 'study_program_id', 'academic_period_id']);

        if ($row === null) {
            return null;
        }

        return $this->withRecap($this->overview($row));
    }

    /**
     * Simpan (atau perbarui) nilai administrasi satu fase untuk seluruh mahasiswa kelompok.
     *
     * @param  list<AdministrationScoreEntry>  $entries
     */
    public function saveAdministrationScores(int $groupId, PhaseCode $phase, int $componentId, array $entries, int $enteredBy): void
    {
        DB::transaction(function () use ($groupId, $phase, $componentId, $entries, $enteredBy): void {
            foreach ($entries as $entry) {
                AdministrationScore::query()->updateOrCreate(
                    ['student_id' => $entry->studentId, 'phase' => $phase->value, 'assessment_component_id' => $componentId],
                    ['ta_group_id' => $groupId, 'score' => $entry->score, 'note' => $entry->note, 'entered_by' => $enteredBy],
                );
            }
        });
    }

    /**
     * F10.2/F10.3: simpan rekap terkini sebagai draf di final_grades (angka per komponen, nilai akhir, dan huruf).
     * Baris yang sudah difinalisasi atau dipublikasikan tidak disentuh.
     *
     * @param  array<string, mixed>  $group  hasil group()
     */
    public function syncDraftGrades(array $group): void
    {
        DB::transaction(function () use ($group): void {
            foreach ($group['gradeRecap']['rows'] as $studentId => $phases) {
                foreach ($phases as $phase => $entry) {
                    if (! $entry['configured']) {
                        continue;
                    }

                    $grade = FinalGrade::query()->firstOrNew(['student_id' => $studentId, 'phase' => $phase]);

                    if ($grade->exists && $grade->status !== 'draft') {
                        continue;
                    }

                    $grade->forceFill([
                        'ta_group_id' => $group['id'],
                        'academic_period_id' => $group['periodId'],
                        'defense_score' => $entry['scores']['defense'],
                        'supervision_score' => $entry['scores']['supervision'],
                        'administration_score' => $entry['scores']['administration'],
                        'final_score' => $entry['raw'],
                        'letter' => $entry['letter'],
                        'status' => 'draft',
                    ])->save();
                }
            }
        });
    }

    /**
     * F10.4: kunci nilai akhir kelompok. Rekap terkini disimpan dulu, lalu seluruh baris draf menjadi "finalized".
     * Syarat diperiksa pemanggil lewat FinalGradePublicationService::assertCanFinalize().
     *
     * @param  array<string, mixed>  $group  hasil group()
     */
    public function finalize(array $group, int $finalizedBy): void
    {
        DB::transaction(function () use ($group, $finalizedBy): void {
            $this->syncDraftGrades($group);
            $now = now();

            foreach (FinalGrade::query()->where('ta_group_id', $group['id'])->where('status', 'draft')->whereNotNull('final_score')->whereNotNull('letter')->get() as $grade) {
                $grade->forceFill([
                    'status' => 'finalized',
                    'finalized_by' => $finalizedBy,
                    'finalized_at' => $now,
                    'decision_history' => [...($grade->decision_history ?? []), ['at' => $now->toAtomString(), 'by' => $finalizedBy, 'action' => 'finalize']],
                ])->save();
            }

            // Fase yang tidak direkap (mis. tidak dikonfigurasi) tidak boleh tertinggal sebagai draf kosong.
            FinalGrade::query()->where('ta_group_id', $group['id'])->where('status', 'draft')->delete();
        });
    }

    /**
     * F10.4: publikasikan nilai akhir yang sudah difinalisasi dan beri tahu mahasiswa kelompok.
     * Syarat diperiksa pemanggil lewat FinalGradePublicationService::assertCanPublish().
     *
     * @param  array<string, mixed>  $group  hasil group()
     */
    public function publish(array $group, int $publishedBy): void
    {
        DB::transaction(function () use ($group, $publishedBy): void {
            $now = now();

            foreach (FinalGrade::query()->where('ta_group_id', $group['id'])->where('status', 'finalized')->get() as $grade) {
                $grade->forceFill([
                    'status' => 'published',
                    'published_at' => $now,
                    'decision_history' => [...($grade->decision_history ?? []), ['at' => $now->toAtomString(), 'by' => $publishedBy, 'action' => 'publish']],
                ])->save();
            }
        });

        $this->notifications->notifyGroup($group['id'], [GroupRole::Member], new NotificationData(
            type: 'final_grade_published',
            title: 'Nilai Tugas Akhir terbit',
            body: 'Koordinator TA mempublikasikan nilai akhir Tugas Akhir Anda.',
            routeName: 'm2.final-grades.mine',
            groupId: $group['id'],
            dedupeKey: "final-grade-published-{$group['id']}",
        ));
    }

    /**
     * F10.4: nilai akhir terbit milik seorang mahasiswa untuk halaman "Nilai" (hanya total dan huruf per fase).
     * Kosong bila belum ada nilai yang dipublikasikan.
     *
     * @return list<array{phase: PhaseCode, stages: string, score: int, letter: string, passed: ?bool, scale: string, publishedAt: CarbonImmutable, finalizedAt: ?CarbonImmutable}>
     */
    public function publishedFor(int $studentId): array
    {
        $cards = [];

        foreach (FinalGrade::query()->where('student_id', $studentId)->where('status', 'published')->orderBy('phase')->get() as $grade) {
            $group = DB::table('ta_groups')->where('id', $grade->ta_group_id)->first(['study_program_id', 'academic_period_id']);
            $scale = $group === null ? [] : $this->gradeScale((int) $group->study_program_id, (int) $group->academic_period_id);
            $minPass = collect($scale)->first(fn (GradeBand $band): bool => $band->isMinPass);
            $band = collect($scale)->first(fn (GradeBand $b): bool => $b->letter === $grade->letter);
            $program = $group === null ? null : $this->periods->studyProgram((int) $group->study_program_id)->code;

            $cards[] = [
                'phase' => $grade->phase,
                'stages' => $group === null ? '' : DB::table('stages')->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)
                    ->where('phase', $grade->phase->value)->where('is_active', true)->whereRaw('lower(name) <> ?', ['artefak akhir'])->orderBy('order')->pluck('name')->implode(' + '),
                'score' => $this->converter->displayScore((float) $grade->final_score),
                'letter' => (string) $grade->letter,
                'passed' => $band === null || $minPass === null ? null : $band->minScore >= $minPass->minScore,
                'scale' => $minPass === null
                    ? "Skala grade {$program}"
                    : "Skala grade {$program} · batas lulus tiap fase: {$minPass->letter} (≥ ".rtrim(rtrim(number_format($minPass->minScore, 2, ',', ''), '0'), ',').')',
                'publishedAt' => CarbonImmutable::instance($grade->published_at),
                'finalizedAt' => $grade->finalized_at === null ? null : CarbonImmutable::instance($grade->finalized_at),
            ];
        }

        return $cards;
    }

    /**
     * Jumlah kelompok yang sudah menyelesaikan kegiatan terakhir tetapi nilai administrasinya belum lengkap (lencana menu).
     */
    public function readyCount(int $studyProgramId): int
    {
        return count(array_filter($this->groups($studyProgramId), fn (array $g): bool => $g['gradeStatus'] === 'ready'));
    }

    /**
     * @return array<string, mixed>
     */
    private function overview(object $row): array
    {
        $summary = $this->gate->summary((int) $row->id);
        $students = array_map(fn ($m): array => ['id' => $m->studentId, 'name' => $m->name, 'username' => $m->username], $summary->members);
        $progress = $this->progress((int) $row->id, (int) $row->study_program_id, (int) $row->academic_period_id);
        $components = $this->administrationComponents((int) $row->study_program_id, (int) $row->academic_period_id);
        $saved = $this->savedScores((int) $row->id, $components);

        $locked = FinalGrade::query()->where('ta_group_id', $row->id)->where('status', '!=', 'draft')->exists();

        $phases = [];
        foreach (PhaseCode::cases() as $phase) {
            $rows = $saved[$phase->value] ?? [];
            $phases[$phase->value] = [
                'phase' => $phase,
                'componentId' => $components[$phase->value] ?? null,
                'scores' => $rows,
                'complete' => $students !== [] && count(array_intersect(array_column($students, 'id'), array_keys($rows))) === count($students),
                'savedAt' => $rows === [] ? null : collect($rows)->max('updatedAt'),
                'finalized' => $locked, // setelah finalisasi, nilai administrasi semua fase tidak dapat diubah
            ];
        }

        $configured = array_filter($phases, fn (array $p): bool => $p['componentId'] !== null);
        $filled = $configured !== [] && collect($configured)->every(fn (array $p): bool => $p['complete']);
        $grades = FinalGrade::query()->where('ta_group_id', $row->id)->get(['status', 'finalized_at', 'published_at']);
        $state = match (true) {
            $grades->isNotEmpty() && $grades->every(fn (FinalGrade $g): bool => $g->status === 'published') => 'published',
            $grades->isNotEmpty() && $grades->every(fn (FinalGrade $g): bool => $g->status !== 'draft') => 'finalized',
            default => 'draft',
        };

        return [
            'id' => (int) $row->id,
            'programId' => (int) $row->study_program_id,
            'periodId' => (int) $row->academic_period_id,
            'code' => (string) $row->official_code,
            'title' => $summary->currentTitle,
            'students' => $students,
            'phases' => $phases,
            'administrationFilled' => $filled,
            'gradeState' => $state,
            'finalizedAt' => $state === 'draft' ? null : $grades->max('finalized_at'),
            'publishedAt' => $state === 'published' ? $grades->max('published_at') : null,
            'gradeStatus' => match (true) {
                $state === 'published' => 'published',
                $state === 'finalized' => 'finalized',
                ! $progress['completed'] => 'blocked',
                $filled => 'administration_filled',
                default => 'ready',
            },
        ] + $progress;
    }

    /**
     * Lengkapi kelompok dengan komponen sidang (NS, NB) dan rekap nilai akhir; status nilai naik menjadi "recap_ready" bila rekap lengkap.
     *
     * @param  array<string, mixed>  $group
     * @return array<string, mixed>
     */
    private function withRecap(array $group): array
    {
        $students = array_map(fn (array $s): array => ['id' => $s['id'], 'name' => $s['name']], $group['students']);

        $group['recaps'] = [];
        foreach ($group['stages'] as $stage) {
            if ($stage['state'] !== 'done' || $stage['scheduleId'] === null) {
                continue;
            }

            $recap = $this->recaps->recap(['scheduleId' => $stage['scheduleId'], 'groupId' => $group['id'], 'stageId' => $stage['id'], 'stageName' => $stage['name']], $students);
            if ($recap !== null) {
                $group['recaps'][] = ['title' => "Komponen {$stage['name']}", 'phase' => $stage['phase'], 'stageName' => $stage['name']] + $recap;
            }
        }

        $group['gradeRecap'] = $this->gradeRecap($group);

        if ($group['gradeStatus'] === 'administration_filled' && $group['gradeRecap']['complete']) {
            $group['gradeStatus'] = 'recap_ready';
        }

        return $group;
    }

    /**
     * F10.2/F10.3: nilai akhir setiap mahasiswa per fase dari komponen berbobot konfigurasi prodi, beserta nilai hurufnya.
     * Komponen penguji memakai NS, komponen pembimbing memakai NB (keduanya dari nilai dosen yang terkunci pada sidang fase itu),
     * dan komponen Koordinator memakai nilai administrasi. Komponen yang belum tersedia disebutkan, dan nilai akhirnya belum dihitung.
     *
     * @param  array<string, mixed>  $group
     * @return array{rows: array<int, array<string, array<string, mixed>>>, missing: array<string, list<string>>, complete: bool, errors: array<string, string>, skipped: array<string, string>, gradable: bool}
     */
    private function gradeRecap(array $group): array
    {
        $components = DB::table('assessment_components')->where('study_program_id', $group['programId'])->where('academic_period_id', $group['periodId'])
            ->whereNull('parent_id')->orderBy('id')->get(['id', 'phase', 'name', 'weight', 'responsible_role'])->groupBy('phase');
        $scale = $this->gradeScale($group['programId'], $group['periodId']);
        $stored = FinalGrade::query()->where('ta_group_id', $group['id'])->where('status', '!=', 'draft')->get()
            ->keyBy(fn (FinalGrade $g): string => $g->student_id.'-'.$g->phase->value);
        $skipped = [];
        $sidang = collect($group['recaps'])->keyBy('phase');

        $rows = [];
        $missing = [];
        $errors = [];
        $complete = $group['completed'] && $group['students'] !== [];
        $anyConfigured = false;

        foreach ($group['students'] as $student) {
            foreach (PhaseCode::cases() as $phase) {
                $entry = ['configured' => false, 'complete' => false, 'raw' => null, 'display' => null, 'letter' => null, 'passed' => null, 'components' => [], 'missing' => [],
                    'scores' => ['defense' => null, 'supervision' => null, 'administration' => null]];
                $phaseComponents = $components[$phase->value] ?? collect();

                // Fase tanpa kegiatan sidang pada konfigurasi prodi tidak pernah punya NS/NB, jadi tidak direkap (bukan "komponen kurang").
                $hasSidang = collect($group['stages'])->contains(fn (array $stage): bool => $stage['phase'] === $phase->value && str_starts_with($stage['name'], 'Sidang'));
                if ($phaseComponents->isNotEmpty() && ! $hasSidang) {
                    $skipped[$phase->value] = "Fase {$phase->label()} tidak memiliki kegiatan sidang pada Konfigurasi Prodi, sehingga nilai akhirnya tidak direkap.";
                }

                if ($phaseComponents->isNotEmpty() && $hasSidang && $group['completed']) {
                    $entry['configured'] = true;
                    $anyConfigured = true;
                    $sidangRow = collect($sidang[$phase->value]['rows'] ?? [])->firstWhere('id', $student['id']);
                    $entry['scores'] = [
                        'defense' => $sidangRow['ns'] ?? null,
                        'supervision' => $sidangRow['nb'] ?? null,
                        'administration' => $group['phases'][$phase->value]['scores'][$student['id']]['score'] ?? null,
                    ];

                    $used = [];
                    $inputs = [];
                    foreach ($phaseComponents as $component) {
                        $type = match ($component->responsible_role) {
                            'coordinator' => 'administration',
                            'supervisor' => 'supervision',
                            default => 'defense',
                        };
                        $inputs[] = new FinalGradeComponentInput(
                            code: (string) $component->id,
                            name: (string) $component->name,
                            weightPercent: (float) $component->weight,
                            score: isset($used[$type]) ? null : $entry['scores'][$type],
                            sourceStage: $type === 'administration' ? 'Koordinator TA' : ($sidang[$phase->value]['stageName'] ?? null),
                        );
                        $used[$type] = true;
                    }

                    try {
                        $recap = $this->calculator->calculatePhase($student['id'], $phase, $inputs, $scale);
                        $names = collect($recap->components)->where('isAvailable', false)->pluck('name')->all();
                        $entry = [
                            'complete' => $recap->isComplete,
                            'raw' => $recap->finalScore,
                            'display' => $recap->grade->displayScore,
                            'letter' => $recap->grade->letter,
                            'passed' => $recap->grade->isPassed,
                            'components' => array_map(fn ($c): array => ['name' => $c->name, 'weight' => $c->weightPercent, 'score' => $c->score, 'weighted' => $c->weightedScore, 'available' => $c->isAvailable, 'source' => $c->sourceStage], $recap->components),
                            'missing' => $names,
                        ] + $entry;
                        $missing[$phase->value] = array_values(array_unique([...($missing[$phase->value] ?? []), ...$names]));
                    } catch (RuleViolationException $e) {
                        $errors[$phase->value] = "Nilai akhir {$phase->label()} belum dapat dihitung: ".collect($e->reasons)->map(fn ($reason): string => $reason->message)->implode(' ').' Periksa Konfigurasi Prodi.';
                    } catch (ValidationException $e) {
                        $errors[$phase->value] = "Nilai akhir {$phase->label()} belum dapat dihitung: ".collect($e->errors())->flatten()->first();
                    }

                    // Nilai yang sudah difinalisasi dibekukan: tampilkan angka dan huruf tersimpan, bukan hitungan ulang.
                    $frozen = $stored[$student['id'].'-'.$phase->value] ?? null;
                    if ($frozen !== null) {
                        $entry = [
                            'complete' => true,
                            'raw' => (float) $frozen->final_score,
                            'display' => $this->converter->displayScore((float) $frozen->final_score),
                            'letter' => $frozen->letter,
                            'missing' => [],
                        ] + $entry;
                        unset($errors[$phase->value]);
                    }

                    $complete = $complete && $entry['complete'];
                }

                $rows[$student['id']][$phase->value] = $entry;
            }
        }

        if ($stored->isNotEmpty()) {
            // Sudah difinalisasi: peringatan hitung ulang tidak relevan lagi.
            $missing = [];
            $errors = [];
        }

        return ['rows' => $rows, 'missing' => array_filter($missing), 'complete' => $complete && $anyConfigured && $errors === [], 'errors' => $errors, 'skipped' => $skipped, 'gradable' => $anyConfigured];
    }

    /**
     * Skala nilai huruf prodi pada periode tersebut, dari batas tertinggi.
     *
     * @return list<GradeBand>
     */
    private function gradeScale(int $studyProgramId, int $periodId): array
    {
        return DB::table('grade_scales')->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
            ->orderByDesc('min_score')->get()
            ->map(fn (object $band): GradeBand => new GradeBand((string) $band->letter, (float) $band->grade_point, (float) $band->min_score, (float) $band->max_score, (bool) $band->is_min_pass, (bool) $band->is_max_extra_window))
            ->all();
    }

    /**
     * Status setiap kegiatan asesmen kelompok. Kegiatan selesai bila keputusannya lulus dan, untuk "Lulus Dengan Perbaikan",
     * revisinya sudah disetujui seluruh dosen.
     *
     * @return array{stages: list<array{id: int, name: string, short: string, phase: string, state: string, label: string, scheduleId: ?int}>, completed: bool, finalStage: string, position: string}
     */
    private function progress(int $groupId, int $studyProgramId, int $periodId): array
    {
        $stages = [];
        $current = null;

        // Tahap checklist "Artefak Akhir" (M11) bukan kegiatan asesmen, jadi tidak menentukan "kegiatan terakhir".
        foreach (DB::table('stages')->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)->where('is_active', true)
            ->whereRaw('lower(name) <> ?', ['artefak akhir'])->orderBy('order')->get(['id', 'name', 'phase']) as $stage) {
            $submission = DB::table('assessment_submissions')->where('ta_group_id', $groupId)->where('stage_id', $stage->id)->orderByDesc('attempt_no')->first(['id', 'status']);
            $result = $submission === null ? null : DB::table('assessment_results as r')
                ->join('assessment_schedules as s', 's.id', '=', 'r.assessment_schedule_id')
                ->where('s.assessment_submission_id', $submission->id)->first(['r.id', 'r.outcome', 's.id as schedule_id']);

            $revising = $result !== null && $result->outcome === 'passed_with_revision'
                && DB::table('revisions')->where('assessment_result_id', $result->id)->where('status', '!=', 'completed')->exists();
            $done = $result !== null && $result->outcome !== 'failed_retake' && ! $revising;

            $label = match (true) {
                $done => 'Selesai',
                $revising => 'Revisi',
                $result !== null => 'Mengulang',
                $submission === null => 'Belum diajukan',
                default => self::SUBMISSION_LABELS[$submission->status] ?? 'Sedang berjalan',
            };

            $state = $done ? 'done' : ($current === null ? 'current' : 'todo');
            $entry = [
                'id' => (int) $stage->id,
                'name' => (string) $stage->name,
                'short' => self::SHORT_NAMES[$stage->name] ?? (string) $stage->name,
                'phase' => (string) $stage->phase,
                'state' => $state,
                'label' => $state === 'todo' ? 'Belum' : $label,
                'scheduleId' => $result === null ? null : (int) $result->schedule_id,
            ];

            if ($state === 'current') {
                $current = $entry;
            }

            $stages[] = $entry;
        }

        $last = $stages === [] ? null : $stages[count($stages) - 1];
        $finalStage = $last['name'] ?? 'Sidang TA-II';
        $completed = $last !== null && $last['state'] === 'done';

        return [
            'stages' => $stages,
            'completed' => $completed,
            'finalStage' => $finalStage,
            'position' => match (true) {
                $completed => "{$finalStage} selesai",
                $current !== null => "{$current['name']} · {$current['label']}",
                default => 'Kegiatan asesmen belum dikonfigurasi',
            },
        ];
    }

    /**
     * Komponen nilai administrasi (penanggung jawab Koordinator) per fase dari konfigurasi prodi.
     *
     * @return array<string, int> fase => id komponen
     */
    private function administrationComponents(int $studyProgramId, int $periodId): array
    {
        $components = [];

        foreach (DB::table('assessment_components')->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
            ->whereNull('parent_id')->where('responsible_role', 'coordinator')->orderBy('id')->get(['id', 'phase']) as $component) {
            $components[$component->phase] ??= (int) $component->id;
        }

        return $components;
    }

    /**
     * Nilai administrasi tersimpan: [fase][id mahasiswa] => skor, catatan, waktu simpan terakhir.
     *
     * @param  array<string, int>  $components
     * @return array<string, array<int, array{score: float, note: ?string, updatedAt: CarbonImmutable}>>
     */
    private function savedScores(int $groupId, array $components): array
    {
        $saved = [];

        foreach (AdministrationScore::query()->where('ta_group_id', $groupId)->whereIn('assessment_component_id', array_values($components))->get() as $row) {
            $saved[$row->phase->value][$row->student_id] = [
                'score' => (float) $row->score,
                'note' => $row->note,
                'updatedAt' => CarbonImmutable::instance($row->updated_at),
            ];
        }

        return $saved;
    }
}
