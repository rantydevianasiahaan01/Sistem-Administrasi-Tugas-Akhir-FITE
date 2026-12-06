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
 * Form penilaian rubrik penguji pada Ruang Ujian (F08.4 + F08.8): membaca rubrik dari konfigurasi prodi,
 * menyimpan nilai dan fakta per butir per mahasiswa, lalu mengunci lembar saat dikirim.
 * Hitungan nilai tetap di ScoreCalculatorService dan aturan kunci di ScoreLockService.
 */
final class ExamScoreWorkspace
{
    /** Komponen nilai sidang (NS) pada tabel score_sheets. */
    public const COMPONENT = 'defense';

    private const EXAMINER_ROLES = ['examiner_1', 'examiner_2'];

    public function __construct(
        private readonly ScoreCalculatorService $calculator,
        private readonly ScoreLockService $locks,
    ) {}

    /**
     * Rubrik nilai sidang untuk penguji: komponen induk, bobot Anda, dan butir (komponen anak) berurutan.
     * Null bila tahap bukan sidang, peran bukan penguji, atau konfigurasi komponen tidak ada.
     *
     * @param  array{groupId: int, stageId: int, stageName: string}  $room
     * @return array{componentId: int, name: string, weight: float, share: float, items: list<array{id: int, name: string, weight: float, description: ?string}>}|null
     */
    public function rubric(array $room, string $role): ?array
    {
        if (! str_starts_with($room['stageName'], 'Sidang') || ! in_array($role, self::EXAMINER_ROLES, true)) {
            return null;
        }

        $group = DB::table('ta_groups')->where('id', $room['groupId'])->first(['study_program_id', 'academic_period_id']);
        $phase = DB::table('stages')->where('id', $room['stageId'])->value('phase');

        if ($group === null || $phase === null) {
            return null;
        }

        $component = DB::table('assessment_components as c')
            ->join('component_assessor_shares as s', 's.assessment_component_id', '=', 'c.id')
            ->where('c.study_program_id', $group->study_program_id)->where('c.academic_period_id', $group->academic_period_id)
            ->where('c.phase', $phase)->whereNull('c.parent_id')->where('s.assessor_role', $role)
            ->orderBy('c.id')
            ->first(['c.id', 'c.name', 'c.weight', 's.share']);

        if ($component === null) {
            return null;
        }

        $items = DB::table('assessment_components')->where('parent_id', $component->id)->orderBy('id')->get(['id', 'name', 'weight', 'rubric'])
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

        return [
            'componentId' => (int) $component->id,
            'name' => (string) $component->name,
            'weight' => (float) $component->weight,
            'share' => (float) $component->share,
            'items' => $items,
        ];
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
     * Lembar nilai penilai ini untuk jadwal tersebut, dikunci id mahasiswa.
     *
     * @return array<int, array{status: ScoreLockStatus, total: ?float, items: array<int, array{score: ?float, evidence: ?string}>}>
     */
    public function sheets(int $scheduleId, int $assessorId): array
    {
        $result = [];

        foreach (ScoreSheet::query()->with('items')
            ->where('assessment_schedule_id', $scheduleId)->where('assessor_id', $assessorId)->where('component', self::COMPONENT)->get() as $sheet) {
            $result[$sheet->student_id] = [
                'status' => $sheet->status,
                'total' => $sheet->total_score === null ? null : (float) $sheet->total_score,
                'items' => $sheet->items->mapWithKeys(fn (ScoreItem $item): array => [
                    $item->assessment_component_id => ['score' => $item->score === null ? null : (float) $item->score, 'evidence' => $item->evidence],
                ])->all(),
            ];
        }

        return $result;
    }

    /** Nilai sidang (0–100) per mahasiswa dari isian saat ini; null bila ada butir belum diisi. @param array<int, array<int, mixed>> $scores */
    public function previewTotals(array $rubric, array $students, array $scores): array
    {
        $totals = [];

        foreach ($students as $student) {
            $items = [];
            foreach ($rubric['items'] as $item) {
                $value = $scores[$student['id']][$item['id']] ?? null;
                if (! is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
                    $items = null;
                    break;
                }
                $items[] = new RubricItemScore((string) $item['id'], $item['name'], $item['weight'], (float) $value);
            }

            $totals[$student['id']] = $items === null || $items === [] ? null : $this->calculator->calculateSheetScore($items);
        }

        return $totals;
    }

    /**
     * Kirim dan kunci seluruh lembar nilai penguji (satu per mahasiswa) dalam satu transaksi.
     * Setiap butir wajib bernilai 0–100 dan berisi fakta; lembar yang sudah terkunci ditolak.
     *
     * @param  array{scheduleId: int, closed: bool}  $room
     * @param  array{items: list<array{id: int, name: string, weight: float, description: ?string}>}  $rubric
     * @param  list<array{id: int, name: string}>  $students
     * @param  array<int|string, array<int|string, mixed>>  $scores  [mahasiswa][butir] => nilai
     * @param  array<int|string, array<int|string, mixed>>  $evidence  [mahasiswa][butir] => fakta
     *
     * @throws ValidationException 422 bila nilai di luar 0–100 atau fakta kosong
     * @throws RuleViolationException 409 bila sidang sudah ditutup, rubrik kosong, atau lembar sudah terkunci
     */
    public function submit(array $room, array $rubric, string $role, int $assessorId, array $students, array $scores, array $evidence): void
    {
        if ($room['closed']) {
            throw RuleViolationException::because([new Reason('exam_closed', 'Sidang sudah ditutup oleh keputusan; nilai tidak dapat dikirim.')]);
        }

        if ($rubric['items'] === [] || $students === []) {
            throw RuleViolationException::because([new Reason('rubric_not_configured', 'Butir rubrik atau mahasiswa kelompok belum tersedia.')]);
        }

        $errors = [];
        $payload = [];

        foreach ($students as $student) {
            foreach ($rubric['items'] as $item) {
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

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $existing = $this->sheets($room['scheduleId'], $assessorId);

        foreach ($students as $student) {
            if (isset($existing[$student['id']])) {
                $this->locks->assertEditable($existing[$student['id']]['status']);
            }
        }

        DB::transaction(function () use ($room, $rubric, $role, $assessorId, $students, $payload, $existing): void {
            foreach ($students as $student) {
                $items = array_map(
                    fn (array $item): RubricItemScore => new RubricItemScore((string) $item['id'], $item['name'], $item['weight'], $payload[$student['id']][$item['id']]['score']),
                    $rubric['items'],
                );
                $total = $this->calculator->calculateSheetScore($items);
                $record = $this->locks->lock($existing[$student['id']]['status'] ?? ScoreLockStatus::Draft, $assessorId);

                $sheet = ScoreSheet::query()->where([
                    'assessment_schedule_id' => $room['scheduleId'], 'student_id' => $student['id'],
                    'assessor_id' => $assessorId, 'component' => self::COMPONENT,
                ])->first() ?? new ScoreSheet([
                    'assessment_schedule_id' => $room['scheduleId'], 'student_id' => $student['id'],
                    'assessor_id' => $assessorId, 'component' => self::COMPONENT,
                ]);

                $sheet->fill([
                    'assessor_role' => $role,
                    'total_score' => round($total, 3),
                    'status' => ScoreLockStatus::Locked,
                    'submitted_at' => $record->lockedAt,
                    'decision_history' => [...($sheet->decision_history ?? []), $record->historyEntry],
                ])->save();

                $sheet->items()->delete();
                foreach ($rubric['items'] as $item) {
                    $sheet->items()->create([
                        'assessment_component_id' => $item['id'],
                        'score' => $payload[$student['id']][$item['id']]['score'],
                        'evidence' => $payload[$student['id']][$item['id']]['evidence'],
                    ]);
                }
            }
        });
    }

    /** Hapus lembar nilai penilai ini untuk jadwal tersebut (hanya demo `?demo=reset`). */
    public function reset(int $scheduleId, int $assessorId): void
    {
        ScoreSheet::query()->where('assessment_schedule_id', $scheduleId)->where('assessor_id', $assessorId)
            ->where('component', self::COMPONENT)->each(fn (ScoreSheet $sheet) => $sheet->delete());
    }
}
