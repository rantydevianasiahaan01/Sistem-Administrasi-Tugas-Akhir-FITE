<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\RubricItemScore;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Models\ScoreItem;
use App\Modules\Modul2\Features\Assessment\Models\ScoreSheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Form penilaian rubrik pada Ruang Ujian (F08.4, F08.7, F08.8): membaca rubrik dari konfigurasi prodi,
 * menyimpan nilai dan fakta per butir per mahasiswa, lalu mengunci lembar saat dikirim.
 * Penguji mengisi Nilai Sidang (NS); pembimbing mengisi NS dan Nilai Bimbingan (NB).
 * Hitungan nilai tetap di ScoreCalculatorService dan aturan kunci di ScoreLockService.
 */
final class ExamScoreWorkspace
{
    /** Nilai sidang (NS) pada score_sheets.component. */
    public const COMPONENT = 'defense';

    /** Nilai bimbingan (NB) pada score_sheets.component. */
    public const COMPONENT_SUPERVISION = 'supervision';

    /** Kode singkat bagian rubrik pada tampilan. */
    private const CODES = [self::COMPONENT => 'NS', self::COMPONENT_SUPERVISION => 'NB'];

    public function __construct(
        private readonly ScoreCalculatorService $calculator,
        private readonly ScoreLockService $locks,
    ) {}

    /**
     * Bagian rubrik yang diisi peran ini pada tahap sidang, berurutan NS lalu NB.
     * Komponen penanggung jawab penguji menjadi NS (defense), komponen penanggung jawab pembimbing menjadi NB (supervision).
     * Kosong bila tahap bukan sidang atau konfigurasi komponen untuk peran ini tidak ada.
     *
     * @param  array{groupId: int, stageId: int, stageName: string}  $room
     * @return list<array{type: string, code: string, label: string, componentId: int, name: string, weight: float, share: float, items: list<array{id: int, name: string, weight: float, description: ?string}>}>
     */
    public function sections(array $room, string $role): array
    {
        if (! str_starts_with($room['stageName'], 'Sidang')) {
            return [];
        }

        $group = DB::table('ta_groups')->where('id', $room['groupId'])->first(['study_program_id', 'academic_period_id']);
        $phase = DB::table('stages')->where('id', $room['stageId'])->value('phase');

        if ($group === null || $phase === null) {
            return [];
        }

        $shareRole = str_starts_with($role, 'supervisor') ? 'supervisor' : $role;

        $components = DB::table('assessment_components as c')
            ->join('component_assessor_shares as s', 's.assessment_component_id', '=', 'c.id')
            ->where('c.study_program_id', $group->study_program_id)->where('c.academic_period_id', $group->academic_period_id)
            ->where('c.phase', $phase)->whereNull('c.parent_id')->where('s.assessor_role', $shareRole)
            ->orderBy('c.id')
            ->get(['c.id', 'c.name', 'c.weight', 'c.responsible_role', 's.share']);

        $sections = [];

        foreach ($components as $component) {
            $type = $component->responsible_role === 'supervisor' ? self::COMPONENT_SUPERVISION : self::COMPONENT;

            if (isset($sections[$type])) {
                continue;
            }

            $sections[$type] = [
                'type' => $type,
                'code' => self::CODES[$type],
                'label' => $type === self::COMPONENT ? "{$room['stageName']} (NS)" : 'Bimbingan '.preg_replace('/^Sidang\s+/', '', $room['stageName']).' (NB)',
                'componentId' => (int) $component->id,
                'name' => (string) $component->name,
                'weight' => (float) $component->weight,
                'share' => (float) $component->share,
                'items' => $this->items((int) $component->id),
            ];
        }

        $urut = array_filter([$sections[self::COMPONENT] ?? null, $sections[self::COMPONENT_SUPERVISION] ?? null]);

        return array_values($urut);
    }

    /** Mahasiswa aktif kelompok, urut nama (kolom tabel rubrik). @return list<array{id: int, name: string}> */
    public function students(int $groupId): array
    {
        return DB::table('group_members as m')->join('users as u', 'u.id', '=', 'm.student_id')
            ->where('m.ta_group_id', $groupId)->where('m.is_active', true)->orderBy('u.name')
            ->get(['u.id', 'u.name'])
            ->map(fn (object $row): array => ['id' => (int) $row->id, 'name' => (string) $row->name])->all();
    }

    /**
     * Data proses pembimbingan dari Modul 1 per mahasiswa: bimbingan valid (MoM disetujui yang dihadiri) dan LA/MoM tervalidasi.
     * Hanya dibaca untuk ditampilkan kepada pembimbing; tidak memengaruhi nilai.
     *
     * @param  list<array{id: int, name: string}>  $students
     * @return list<array{id: int, name: string, valid: int, minimum: int, validated: bool}>
     */
    public function guidance(int $groupId, int $stageId, array $students): array
    {
        $group = DB::table('ta_groups')->where('id', $groupId)->first(['study_program_id', 'academic_period_id']);
        $phase = (string) DB::table('stages')->where('id', $stageId)->value('phase');
        $parameters = $group === null ? null : DB::table('program_configurations')
            ->where('study_program_id', $group->study_program_id)->where('academic_period_id', $group->academic_period_id)->value('parameters');
        $minimum = (int) (is_string($parameters) ? (json_decode($parameters, true)['min_guidance']['count'] ?? 0) : 0);

        return array_map(function (array $student) use ($groupId, $phase, $minimum): array {
            $valid = DB::table('mom_attendances as a')->join('minutes_of_meetings as m', 'm.id', '=', 'a.mom_id')
                ->where('m.ta_group_id', $groupId)->where('m.status', 'approved')
                ->where('a.user_id', $student['id'])->where('a.attendance_status', 'present')->count();

            $validated = DB::table('guidance_forms')->where('ta_group_id', $groupId)->where('phase', $phase)
                ->where(fn ($q) => $q->where('student_id', $student['id'])->orWhereNull('student_id'))
                ->where('status', 'approved')->exists();

            return $student + ['valid' => $valid, 'minimum' => $minimum, 'validated' => $validated];
        }, $students);
    }

    /**
     * Lembar nilai penilai ini untuk jadwal tersebut, dikunci jenis lalu id mahasiswa.
     *
     * @return array<string, array<int, array{status: ScoreLockStatus, total: ?float, items: array<int, array{score: ?float, evidence: ?string}>}>>
     */
    public function sheets(int $scheduleId, int $assessorId): array
    {
        $result = [];

        foreach (ScoreSheet::query()->with('items')
            ->where('assessment_schedule_id', $scheduleId)->where('assessor_id', $assessorId)
            ->whereIn('component', [self::COMPONENT, self::COMPONENT_SUPERVISION])->get() as $sheet) {
            $result[$sheet->component][$sheet->student_id] = [
                'status' => $sheet->status,
                'total' => $sheet->total_score === null ? null : (float) $sheet->total_score,
                'items' => $sheet->items->mapWithKeys(fn (ScoreItem $item): array => [
                    $item->assessment_component_id => ['score' => $item->score === null ? null : (float) $item->score, 'evidence' => $item->evidence],
                ])->all(),
            ];
        }

        return $result;
    }

    /**
     * Nilai (0–100) per jenis lalu mahasiswa dari isian saat ini; null bila ada butir belum diisi.
     *
     * @param  list<array<string, mixed>>  $sections
     * @param  list<array{id: int, name: string}>  $students
     * @param  array<int|string, array<int|string, mixed>>  $scores
     * @return array<string, array<int, ?float>>
     */
    public function previewTotals(array $sections, array $students, array $scores): array
    {
        $totals = [];

        foreach ($sections as $section) {
            foreach ($students as $student) {
                $items = [];
                foreach ($section['items'] as $item) {
                    $value = $scores[$student['id']][$item['id']] ?? null;
                    if (! is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
                        $items = null;
                        break;
                    }
                    $items[] = new RubricItemScore((string) $item['id'], $item['name'], $item['weight'], (float) $value);
                }

                $totals[$section['type']][$student['id']] = $items === null || $items === [] ? null : $this->calculator->calculateSheetScore($items);
            }
        }

        return $totals;
    }

    /**
     * Kirim dan kunci seluruh lembar nilai penilai (satu per mahasiswa per bagian rubrik) dalam satu transaksi.
     * Setiap butir wajib bernilai 0–100 dan berisi fakta; lembar yang sudah terkunci ditolak.
     *
     * @param  array{scheduleId: int, closed: bool}  $room
     * @param  list<array{type: string, items: list<array{id: int, name: string, weight: float, description: ?string}>}>  $sections
     * @param  list<array{id: int, name: string}>  $students
     * @param  array<int|string, array<int|string, mixed>>  $scores  [mahasiswa][butir] => nilai
     * @param  array<int|string, array<int|string, mixed>>  $evidence  [mahasiswa][butir] => fakta
     *
     * @throws ValidationException 422 bila nilai di luar 0–100 atau fakta kosong
     * @throws RuleViolationException 409 bila sidang sudah ditutup, rubrik kosong, atau lembar sudah terkunci
     */
    public function submit(array $room, array $sections, string $role, int $assessorId, array $students, array $scores, array $evidence): void
    {
        if ($room['closed']) {
            throw RuleViolationException::because([new Reason('exam_closed', 'Sidang sudah ditutup oleh keputusan; nilai tidak dapat dikirim.')]);
        }

        if ($sections === [] || $students === [] || collect($sections)->contains(fn (array $section): bool => $section['items'] === [])) {
            throw RuleViolationException::because([new Reason('rubric_not_configured', 'Butir rubrik atau mahasiswa kelompok belum tersedia.')]);
        }

        $errors = [];
        $payload = [];

        foreach ($sections as $section) {
            foreach ($students as $student) {
                foreach ($section['items'] as $item) {
                    $key = "nilai.{$student['id']}.{$item['id']}";
                    $score = $scores[$student['id']][$item['id']] ?? null;
                    $fact = trim((string) ($evidence[$student['id']][$item['id']] ?? ''));

                    if (! is_numeric($score) || (float) $score < 0 || (float) $score > 100) {
                        $errors[$key] = "Nilai {$item['name']} untuk {$student['name']} harus berupa angka 0–100.";
                    }
                    if ($fact === '') {
                        $errors["fakta.{$student['id']}.{$item['id']}"] = "Fakta {$item['name']} untuk {$student['name']} wajib diisi.";
                    }
                    if (! isset($errors[$key])) {
                        $payload[$student['id']][$item['id']] = ['score' => round((float) $score, 2), 'evidence' => $fact];
                    }
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $existing = $this->sheets($room['scheduleId'], $assessorId);

        foreach ($sections as $section) {
            foreach ($students as $student) {
                if (isset($existing[$section['type']][$student['id']])) {
                    $this->locks->assertEditable($existing[$section['type']][$student['id']]['status']);
                }
            }
        }

        DB::transaction(function () use ($room, $sections, $role, $assessorId, $students, $payload, $existing): void {
            foreach ($sections as $section) {
                foreach ($students as $student) {
                    $this->storeSheet($room['scheduleId'], $section, $role, $assessorId, $student['id'], $payload[$student['id']], $existing[$section['type']][$student['id']]['status'] ?? ScoreLockStatus::Draft);
                }
            }
        });
    }

    /**
     * Simpan isian rubrik sebagai draf (AC-F08.4-04): nilai dan fakta boleh belum lengkap, lembar tidak terkunci,
     * dan belum dihitung sebagai nilai terkirim. Lembar terkunci ditolak; lembar yang kuncinya dibuka tetap
     * berstatus "unlocked" sampai penilai mengirim ulang.
     *
     * @param  array{scheduleId: int, closed: bool}  $room
     * @param  list<array{type: string, items: list<array{id: int, name: string, weight: float, description: ?string}>}>  $sections
     * @param  list<array{id: int, name: string}>  $students
     * @param  array<int|string, array<int|string, mixed>>  $scores  [mahasiswa][butir] => nilai (boleh kosong)
     * @param  array<int|string, array<int|string, mixed>>  $evidence  [mahasiswa][butir] => fakta (boleh kosong)
     *
     * @throws ValidationException 422 bila ada nilai terisi di luar 0–100
     * @throws RuleViolationException 409 bila sidang sudah ditutup, rubrik kosong, atau lembar sudah terkunci
     */
    public function saveDraft(array $room, array $sections, string $role, int $assessorId, array $students, array $scores, array $evidence): void
    {
        if ($room['closed']) {
            throw RuleViolationException::because([new Reason('exam_closed', 'Sidang sudah ditutup oleh keputusan; nilai tidak dapat disimpan.')]);
        }

        if ($sections === [] || $students === [] || collect($sections)->contains(fn (array $section): bool => $section['items'] === [])) {
            throw RuleViolationException::because([new Reason('rubric_not_configured', 'Butir rubrik atau mahasiswa kelompok belum tersedia.')]);
        }

        $errors = [];
        $payload = [];

        foreach ($sections as $section) {
            foreach ($students as $student) {
                foreach ($section['items'] as $item) {
                    $score = $scores[$student['id']][$item['id']] ?? null;
                    $fact = trim((string) ($evidence[$student['id']][$item['id']] ?? ''));
                    $hasScore = $score !== null && trim((string) $score) !== '';

                    if ($hasScore && (! is_numeric($score) || (float) $score < 0 || (float) $score > 100)) {
                        $errors["nilai.{$student['id']}.{$item['id']}"] = "Nilai {$item['name']} untuk {$student['name']} harus berupa angka 0–100.";

                        continue;
                    }

                    $payload[$section['type']][$student['id']][$item['id']] = [
                        'score' => $hasScore ? round((float) $score, 2) : null,
                        'evidence' => $fact === '' ? null : $fact,
                    ];
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $existing = $this->sheets($room['scheduleId'], $assessorId);

        foreach ($sections as $section) {
            foreach ($students as $student) {
                if (isset($existing[$section['type']][$student['id']])) {
                    $this->locks->assertEditable($existing[$section['type']][$student['id']]['status']);
                }
            }
        }

        DB::transaction(function () use ($room, $sections, $role, $assessorId, $students, $payload, $existing): void {
            foreach ($sections as $section) {
                foreach ($students as $student) {
                    $this->storeDraftSheet(
                        $room['scheduleId'], $section['type'], $role, $assessorId, $student['id'],
                        $payload[$section['type']][$student['id']], $existing[$section['type']][$student['id']]['status'] ?? null,
                    );
                }
            }
        });
    }

    /** Hapus lembar nilai penilai ini untuk jadwal tersebut (hanya demo `?demo=reset`). */
    public function reset(int $scheduleId, int $assessorId): void
    {
        ScoreSheet::query()->where('assessment_schedule_id', $scheduleId)->where('assessor_id', $assessorId)
            ->whereIn('component', [self::COMPONENT, self::COMPONENT_SUPERVISION])->each(fn (ScoreSheet $sheet) => $sheet->delete());
    }

    /**
     * Simpan satu lembar sebagai draf. Lembar yang sama sekali kosong tidak dibuat (atau dihapus bila drafnya sudah ada).
     *
     * @param  array<int, array{score: ?float, evidence: ?string}>  $values  [butir] => nilai dan fakta
     */
    private function storeDraftSheet(int $scheduleId, string $type, string $role, int $assessorId, int $studentId, array $values, ?ScoreLockStatus $current): void
    {
        $keys = ['assessment_schedule_id' => $scheduleId, 'student_id' => $studentId, 'assessor_id' => $assessorId, 'component' => $type];
        $sheet = ScoreSheet::query()->where($keys)->first();
        $empty = collect($values)->every(fn (array $v): bool => $v['score'] === null && $v['evidence'] === null);

        if ($empty) {
            $sheet?->delete();

            return;
        }

        $sheet ??= new ScoreSheet($keys);
        $sheet->fill([
            'assessor_role' => $role,
            'status' => $current === ScoreLockStatus::Unlocked ? ScoreLockStatus::Unlocked : ScoreLockStatus::Draft,
        ])->save();

        $sheet->items()->delete();
        foreach ($values as $componentId => $value) {
            if ($value['score'] === null && $value['evidence'] === null) {
                continue;
            }
            $sheet->items()->create(['assessment_component_id' => $componentId, 'score' => $value['score'], 'evidence' => $value['evidence']]);
        }
    }

    /**
     * Simpan dan kunci satu lembar (satu mahasiswa, satu bagian rubrik) beserta butirnya.
     *
     * @param  array{type: string, items: list<array{id: int, name: string, weight: float, description: ?string}>}  $section
     * @param  array<int, array{score: float, evidence: string}>  $values  [butir] => nilai dan fakta
     */
    private function storeSheet(int $scheduleId, array $section, string $role, int $assessorId, int $studentId, array $values, ScoreLockStatus $current): void
    {
        $items = array_map(
            fn (array $item): RubricItemScore => new RubricItemScore((string) $item['id'], $item['name'], $item['weight'], $values[$item['id']]['score']),
            $section['items'],
        );
        $total = $this->calculator->calculateSheetScore($items);
        $record = $this->locks->lock($current, $assessorId);

        $keys = ['assessment_schedule_id' => $scheduleId, 'student_id' => $studentId, 'assessor_id' => $assessorId, 'component' => $section['type']];
        $sheet = ScoreSheet::query()->where($keys)->first() ?? new ScoreSheet($keys);

        $sheet->fill([
            'assessor_role' => $role,
            'total_score' => round($total, 3),
            'status' => ScoreLockStatus::Locked,
            'submitted_at' => $record->lockedAt,
            'decision_history' => [...($sheet->decision_history ?? []), $record->historyEntry],
        ])->save();

        $sheet->items()->delete();
        foreach ($section['items'] as $item) {
            $sheet->items()->create([
                'assessment_component_id' => $item['id'],
                'score' => $values[$item['id']]['score'],
                'evidence' => $values[$item['id']]['evidence'],
            ]);
        }
    }

    /** Butir rubrik (komponen anak) sebuah komponen, berurutan. @return list<array{id: int, name: string, weight: float, description: ?string}> */
    private function items(int $componentId): array
    {
        return DB::table('assessment_components')->where('parent_id', $componentId)->orderBy('id')->get(['id', 'name', 'weight', 'rubric'])
            ->map(function (object $row): array {
                $criteria = is_string($row->rubric) ? json_decode($row->rubric, true) : null;
                $description = is_array($criteria) ? ($criteria[0]['description'] ?? null) : null;

                return [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                    'weight' => (float) $row->weight,
                    'description' => is_string($description) && $description !== '' ? $description : null,
                ];
            })->all();
    }
}
