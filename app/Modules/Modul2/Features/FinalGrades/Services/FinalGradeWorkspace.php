<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Services;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Configuration\GradeBand;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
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
 * Aturan ada di AdministrationScoreService, FinalGradeCalculator, dan GradeConverterService; kelas ini hanya memuat data dan menyimpan hasilnya.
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

        $phases = [];
        foreach (PhaseCode::cases() as $phase) {
            $rows = $saved[$phase->value] ?? [];
            $phases[$phase->value] = [
                'phase' => $phase,
                'componentId' => $components[$phase->value] ?? null,
                'scores' => $rows,
                'complete' => $students !== [] && count(array_intersect(array_column($students, 'id'), array_keys($rows))) === count($students),
                'savedAt' => $rows === [] ? null : collect($rows)->max('updatedAt'),
                'finalized' => FinalGrade::query()->where('ta_group_id', $row->id)->where('phase', $phase->value)->where('status', '!=', 'draft')->exists(),
            ];
        }

        $configured = array_filter($phases, fn (array $p): bool => $p['componentId'] !== null);
        $filled = $configured !== [] && collect($configured)->every(fn (array $p): bool => $p['complete']);
        $published = FinalGrade::query()->where('ta_group_id', $row->id)->where('status', 'published')->exists();

        return [
            'id' => (int) $row->id,
            'programId' => (int) $row->study_program_id,
            'periodId' => (int) $row->academic_period_id,
            'code' => (string) $row->official_code,
            'title' => $summary->currentTitle,
            'students' => $students,
            'phases' => $phases,
            'administrationFilled' => $filled,
            'gradeStatus' => match (true) {
                $published => 'published',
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
     * @return array{rows: array<int, array<string, array<string, mixed>>>, missing: array<string, list<string>>, complete: bool, errors: array<string, string>}
     */
    private function gradeRecap(array $group): array
    {
        $components = DB::table('assessment_components')->where('study_program_id', $group['programId'])->where('academic_period_id', $group['periodId'])
            ->whereNull('parent_id')->orderBy('id')->get(['id', 'phase', 'name', 'weight', 'responsible_role'])->groupBy('phase');
        $scale = DB::table('grade_scales')->where('study_program_id', $group['programId'])->where('academic_period_id', $group['periodId'])
            ->orderByDesc('min_score')->get()
            ->map(fn (object $band): GradeBand => new GradeBand((string) $band->letter, (float) $band->grade_point, (float) $band->min_score, (float) $band->max_score, (bool) $band->is_min_pass, (bool) $band->is_max_extra_window))
            ->all();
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

                if ($phaseComponents->isNotEmpty() && $group['completed']) {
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

                    $complete = $complete && $entry['complete'];
                }

                $rows[$student['id']][$phase->value] = $entry;
            }
        }

        return ['rows' => $rows, 'missing' => array_filter($missing), 'complete' => $complete && $anyConfigured && $errors === [], 'errors' => $errors];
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

        foreach (DB::table('stages')->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)->where('is_active', true)
            ->orderBy('order')->get(['id', 'name', 'phase']) as $stage) {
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
