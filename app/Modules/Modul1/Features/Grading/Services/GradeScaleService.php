<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Contracts\Configuration\GradingConfigChanged;
use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Features\Grading\Models\GradeScale;
use App\Modules\Modul1\Features\Grading\Models\ResultClassification;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Skala nilai dan klasifikasi hasil (FR-M01-07; Route API v3 §5 `CP/grade-scale`).
 *
 * Skala (`bands`):
 * - Huruf unik (maks. 2 karakter, disimpan huruf besar), bobot 0–4, rentang 0–100 inklusif dengan 2 desimal.
 * - Seluruh rentang harus menutup 0–100 tanpa celah dan tanpa tumpang tindih: rentang berikutnya mulai tepat
 *   0,01 di atas batas atas rentang sebelumnya (sama dengan data contoh: AB 76–80,99, A 81–100). Selain itu
 *   → 422 beserta `issues` (AC2).
 * - Bobot huruf tidak boleh turun saat rentang naik.
 * - Tepat satu huruf minimum lulus (`is_min_pass`); paling banyak satu huruf maksimal jendela Tambahan
 *   (`is_max_extra_window`).
 * - Skala disimpan ulang seluruhnya (tidak ada tabel lain yang merujuk id `grade_scales`).
 *
 * Klasifikasi hasil (`classifications`): nama unik, deskripsi opsional, urutan = urutan daftar. Node ber-`id`
 * diperbarui, tanpa `id` dibuat, yang tidak dikirim dihapus; menghapus ditolak (409) bila periode sudah punya
 * kelompok (snapshot merujuk id) atau sudah dipakai keputusan sidang Modul 2 (FK `assessment_results`).
 *
 * Setiap perubahan memicu GradingConfigChanged (versi konfigurasi naik di transaksi yang sama, R-16/BR-36);
 * kiriman yang sama persis tidak menaikkan versi.
 */
final class GradeScaleService
{
    public const MAX_BANDS = 15;

    public const MAX_CLASSIFICATIONS = 20;

    public const MAX_GRADE_POINT = 4.0;

    /** Skala dan kategori keputusan S1IF (PRD Modul 2 AC-F10.3-01, AC-F08.6-02) sebagai titik awal pengisian. */
    public const TEMPLATE_S1IF = [
        'bands' => [
            ['letter' => 'A', 'grade_point' => 4.0, 'min_score' => 79.5, 'max_score' => 100, 'is_min_pass' => false, 'is_max_extra_window' => false],
            ['letter' => 'AB', 'grade_point' => 3.5, 'min_score' => 72, 'max_score' => 79.49, 'is_min_pass' => false, 'is_max_extra_window' => false],
            ['letter' => 'B', 'grade_point' => 3.0, 'min_score' => 64.5, 'max_score' => 71.99, 'is_min_pass' => false, 'is_max_extra_window' => false],
            ['letter' => 'BC', 'grade_point' => 2.5, 'min_score' => 57, 'max_score' => 64.49, 'is_min_pass' => false, 'is_max_extra_window' => false],
            ['letter' => 'C', 'grade_point' => 2.0, 'min_score' => 49.5, 'max_score' => 56.99, 'is_min_pass' => true, 'is_max_extra_window' => true],
            ['letter' => 'D', 'grade_point' => 1.0, 'min_score' => 34, 'max_score' => 49.49, 'is_min_pass' => false, 'is_max_extra_window' => false],
            ['letter' => 'E', 'grade_point' => 0.0, 'min_score' => 0, 'max_score' => 33.99, 'is_min_pass' => false, 'is_max_extra_window' => false],
        ],
        'classifications' => [
            ['name' => 'Lulus Tanpa Perbaikan', 'description' => null],
            ['name' => 'Lulus Dengan Perbaikan', 'description' => null],
            ['name' => 'Tidak Lulus dengan Seminar/Sidang Ulang', 'description' => null],
            ['name' => 'Tidak Lulus', 'description' => null],
        ],
    ];

    /** @var array<string, list<string>> */
    private array $errors = [];

    /** @var list<array{type: string, letters: list<string>, from: float, to: float}> */
    private array $issues = [];

    public function __construct(
        private readonly Container $app,
        private readonly Dispatcher $events,
    ) {}

    /**
     * @return array{bands: list<array<string, mixed>>, classifications: list<array<string, mixed>>}
     */
    public function current(int $studyProgramId, int $periodId): array
    {
        return [
            'bands' => $this->bandsQuery($studyProgramId, $periodId)->orderByDesc('min_score')->get()
                ->map(fn (GradeScale $g) => [
                    'letter' => $g->letter,
                    'grade_point' => (float) $g->grade_point,
                    'min_score' => (float) $g->min_score,
                    'max_score' => (float) $g->max_score,
                    'is_min_pass' => (bool) $g->is_min_pass,
                    'is_max_extra_window' => (bool) $g->is_max_extra_window,
                ])->values()->all(),
            'classifications' => $this->classificationsQuery($studyProgramId, $periodId)->orderBy('order')->orderBy('id')->get()
                ->map(fn (ResultClassification $r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'description' => $r->description,
                    'order' => $r->order,
                ])->values()->all(),
        ];
    }

    /**
     * PUT: simpan skala dan klasifikasi sekaligus.
     *
     * @return array{bands: list<array<string, mixed>>, classifications: list<array<string, mixed>>}
     *
     * @throws GradeScaleException 422
     * @throws RuleViolationException 409
     */
    public function replace(int $studyProgramId, int $periodId, mixed $bands, mixed $classifications): array
    {
        $this->errors = $this->issues = [];
        $existing = $this->classificationsQuery($studyProgramId, $periodId)->get()->keyBy('id');

        $normalizedBands = $this->bands($bands);
        $normalizedClassifications = $this->classifications($classifications, $existing);
        if ($this->errors !== []) {
            throw GradeScaleException::from($this->errors, $this->issues);
        }

        $before = $this->current($studyProgramId, $periodId);
        if ($this->canonical($normalizedBands, $normalizedClassifications) === $this->canonical($before['bands'], $before['classifications'])) {
            return $before; // tidak ada perubahan: versi tidak naik
        }

        $kept = array_values(array_filter(array_column($normalizedClassifications, 'id')));
        $removed = array_values(array_diff($existing->keys()->all(), $kept));
        if ($removed !== [] && $this->periodHasGroups($periodId)) {
            throw $this->inUse();
        }

        try {
            DB::transaction(function () use ($studyProgramId, $periodId, $normalizedBands, $normalizedClassifications, $existing, $removed) {
                $this->bandsQuery($studyProgramId, $periodId)->delete();
                foreach ($normalizedBands as $b) {
                    GradeScale::query()->create($b + ['study_program_id' => $studyProgramId, 'academic_period_id' => $periodId]);
                }

                if ($removed !== []) {
                    ResultClassification::query()->whereKey($removed)->delete();
                }
                // Nama sementara dulu agar pertukaran nama tidak melanggar UNIQUE (prodi, periode, nama).
                foreach ($normalizedClassifications as $c) {
                    if ($c['id'] !== null && $existing[$c['id']]->name !== $c['name']) {
                        $existing[$c['id']]->forceFill(['name' => '__tmp_'.$c['id']])->save();
                    }
                }
                foreach ($normalizedClassifications as $i => $c) {
                    $attrs = ['name' => $c['name'], 'description' => $c['description'], 'order' => $i + 1];
                    if ($c['id'] !== null) {
                        $existing[$c['id']]->fill($attrs)->save();
                    } else {
                        ResultClassification::query()->create($attrs + ['study_program_id' => $studyProgramId, 'academic_period_id' => $periodId]);
                    }
                }

                $this->events->dispatch(new GradingConfigChanged($studyProgramId, $periodId));
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23503') { // sudah dipakai keputusan sidang (Modul 2)
                throw $this->inUse();
            }
            throw $e;
        }

        return $this->current($studyProgramId, $periodId);
    }

    /** @return list<array<string, mixed>> */
    private function bands(mixed $items): array
    {
        if (! is_array($items) || ! array_is_list($items) || $items === []) {
            $this->error('bands', 'Skala nilai wajib berisi paling sedikit satu huruf.');

            return [];
        }
        if (count($items) > self::MAX_BANDS) {
            $this->error('bands', 'Paling banyak '.self::MAX_BANDS.' huruf.');

            return [];
        }

        $out = [];
        $letters = [];
        $fieldsValid = true;
        foreach ($items as $i => $b) {
            $p = "bands.$i";
            $b = is_array($b) ? $b : [];

            $letter = is_string($b['letter'] ?? null) ? mb_strtoupper(trim($b['letter'])) : '';
            if ($letter === '') {
                $this->error("$p.letter", 'Huruf wajib diisi.');
            } elseif (mb_strlen($letter) > 2) {
                $this->error("$p.letter", 'Huruf paling panjang 2 karakter.');
            } elseif (isset($letters[$letter])) {
                $this->error("$p.letter", "Huruf $letter dipakai lebih dari sekali.");
            }
            $letters[$letter] = true;

            $point = $b['grade_point'] ?? null;
            if (! is_numeric($point) || (float) $point < 0 || (float) $point > self::MAX_GRADE_POINT) {
                $this->error("$p.grade_point", 'Bobot huruf harus angka 0–4.');
                $fieldsValid = false;
                $point = 0;
            }

            $min = $b['min_score'] ?? null;
            $max = $b['max_score'] ?? null;
            $rangeValid = true;
            foreach (['min_score' => $min, 'max_score' => $max] as $field => $value) {
                if (! is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
                    $this->error("$p.$field", 'Nilai batas harus angka 0–100.');
                    $rangeValid = false;
                }
            }
            if ($rangeValid && round((float) $min, 2) > round((float) $max, 2)) {
                $this->error("$p.max_score", 'Batas atas tidak boleh lebih kecil dari batas bawah.');
                $rangeValid = false;
            }
            $fieldsValid = $fieldsValid && $rangeValid;

            $out[] = [
                'letter' => $letter,
                'grade_point' => round((float) $point, 2),
                'min_score' => $rangeValid ? round((float) $min, 2) : 0.0,
                'max_score' => $rangeValid ? round((float) $max, 2) : 0.0,
                'is_min_pass' => filter_var($b['is_min_pass'] ?? false, FILTER_VALIDATE_BOOL),
                'is_max_extra_window' => filter_var($b['is_max_extra_window'] ?? false, FILTER_VALIDATE_BOOL),
            ];
        }

        $minPass = count(array_filter($out, fn ($b) => $b['is_min_pass']));
        if ($minPass !== 1) {
            $this->error('is_min_pass', 'Tandai tepat satu huruf minimum lulus.');
        }
        if (count(array_filter($out, fn ($b) => $b['is_max_extra_window'])) > 1) {
            $this->error('is_max_extra_window', 'Paling banyak satu huruf maksimal untuk jendela Tambahan.');
        }

        if ($fieldsValid) {
            $this->coverage($out);
        }

        // Disimpan dan dikembalikan urut nilai tertinggi lebih dulu.
        usort($out, fn ($a, $b) => $b['min_score'] <=> $a['min_score']);

        return $out;
    }

    /** Cek cakupan 0–100 tanpa celah/tumpang tindih dan bobot yang tidak turun. @param list<array<string, mixed>> $bands */
    private function coverage(array $bands): void
    {
        usort($bands, fn ($a, $b) => [$a['min_score'], $a['max_score']] <=> [$b['min_score'], $b['max_score']]);

        $lowest = $bands[0];
        if ($lowest['min_score'] > 0) {
            $this->error('bands', sprintf('Skala harus mulai dari 0; huruf terendah (%s) mulai dari %s.', $lowest['letter'], self::fmt($lowest['min_score'])));
            $this->issues[] = ['type' => 'start', 'letters' => [$lowest['letter']], 'from' => 0.0, 'to' => round($lowest['min_score'] - 0.01, 2)];
        }
        $highest = end($bands);
        if ($highest['max_score'] < 100) {
            $this->error('bands', sprintf('Skala harus berakhir di 100; huruf tertinggi (%s) berakhir di %s.', $highest['letter'], self::fmt($highest['max_score'])));
            $this->issues[] = ['type' => 'end', 'letters' => [$highest['letter']], 'from' => round($highest['max_score'] + 0.01, 2), 'to' => 100.0];
        }

        for ($i = 1; $i < count($bands); $i++) {
            $lower = $bands[$i - 1];
            $upper = $bands[$i];
            $expected = round($lower['max_score'] + 0.01, 2);

            if ($upper['min_score'] <= $lower['max_score']) {
                $this->error('bands', sprintf(
                    'Rentang %s (%s–%s) tumpang tindih dengan %s (%s–%s).',
                    $upper['letter'], self::fmt($upper['min_score']), self::fmt($upper['max_score']),
                    $lower['letter'], self::fmt($lower['min_score']), self::fmt($lower['max_score']),
                ));
                $this->issues[] = ['type' => 'overlap', 'letters' => [$lower['letter'], $upper['letter']],
                    'from' => $upper['min_score'], 'to' => min($lower['max_score'], $upper['max_score'])];
            } elseif ($upper['min_score'] > $expected) {
                $to = round($upper['min_score'] - 0.01, 2);
                $this->error('bands', sprintf(
                    'Ada celah antara %s (s.d. %s) dan %s (mulai %s): nilai %s belum punya huruf.',
                    $lower['letter'], self::fmt($lower['max_score']), $upper['letter'], self::fmt($upper['min_score']),
                    $expected === $to ? self::fmt($expected) : self::fmt($expected).'–'.self::fmt($to),
                ));
                $this->issues[] = ['type' => 'gap', 'letters' => [$lower['letter'], $upper['letter']], 'from' => $expected, 'to' => $to];
            }

            if ($upper['grade_point'] < $lower['grade_point']) {
                $this->error('bands', sprintf('Bobot %s (%s) lebih kecil dari %s (%s) padahal rentangnya lebih tinggi.',
                    $upper['letter'], self::fmt($upper['grade_point']), $lower['letter'], self::fmt($lower['grade_point'])));
            }
        }
    }

    /**
     * @param  Collection<int, ResultClassification>  $existing
     * @return list<array{id: int|null, name: string, description: string|null}>
     */
    private function classifications(mixed $items, Collection $existing): array
    {
        if ($items === null) {
            $items = [];
        }
        if (! is_array($items) || ! array_is_list($items)) {
            $this->error('classifications', 'Klasifikasi hasil harus berupa daftar.');

            return [];
        }
        if (count($items) > self::MAX_CLASSIFICATIONS) {
            $this->error('classifications', 'Paling banyak '.self::MAX_CLASSIFICATIONS.' klasifikasi hasil.');

            return [];
        }

        $out = [];
        $names = [];
        $seen = [];
        foreach ($items as $i => $c) {
            $p = "classifications.$i";
            $c = is_array($c) ? $c : [];

            $id = $c['id'] ?? null;
            if ($id !== null && $id !== '') {
                if (! is_numeric($id) || ! $existing->has((int) $id)) {
                    $this->error("$p.id", 'Klasifikasi tidak ditemukan pada periode ini.');
                    $id = null;
                } elseif (isset($seen[(int) $id])) {
                    $this->error("$p.id", 'Klasifikasi yang sama dikirim lebih dari sekali.');
                    $id = null;
                } else {
                    $id = (int) $id;
                    $seen[$id] = true;
                }
            } else {
                $id = null;
            }

            $name = is_string($c['name'] ?? null) ? trim($c['name']) : '';
            $key = mb_strtolower($name);
            if ($name === '') {
                $this->error("$p.name", 'Nama klasifikasi wajib diisi.');
            } elseif (mb_strlen($name) > 100) {
                $this->error("$p.name", 'Nama klasifikasi paling panjang 100 karakter.');
            } elseif (str_starts_with($name, '__tmp_')) {
                $this->error("$p.name", 'Nama klasifikasi tidak valid.');
            } elseif (isset($names[$key])) {
                $this->error("$p.name", 'Nama klasifikasi sudah dipakai.');
            }
            $names[$key] = true;

            $description = $c['description'] ?? null;
            if ($description !== null && ! is_string($description)) {
                $this->error("$p.description", 'Deskripsi harus berupa teks.');
                $description = null;
            }
            $description = $description === null || trim($description) === '' ? null : trim($description);
            if ($description !== null && mb_strlen($description) > 1000) {
                $this->error("$p.description", 'Deskripsi paling panjang 1000 karakter.');
            }

            $out[] = ['id' => $id, 'name' => $name, 'description' => $description];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $bands
     * @param  list<array<string, mixed>>  $classifications
     * @return array<int, mixed>
     */
    private function canonical(array $bands, array $classifications): array
    {
        usort($bands, fn ($a, $b) => $b['min_score'] <=> $a['min_score']);

        return [
            array_map(fn ($b) => [$b['letter'], round((float) $b['grade_point'], 2), round((float) $b['min_score'], 2),
                round((float) $b['max_score'], 2), (bool) $b['is_min_pass'], (bool) $b['is_max_extra_window']], $bands),
            array_map(fn ($c) => [$c['id'], $c['name'], $c['description']], array_values($classifications)),
        ];
    }

    private function bandsQuery(int $studyProgramId, int $periodId)
    {
        return GradeScale::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId);
    }

    private function classificationsQuery(int $studyProgramId, int $periodId)
    {
        return ResultClassification::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId);
    }

    private function error(string $key, string $message): void
    {
        $this->errors[$key][] = $message;
    }

    private function periodHasGroups(int $periodId): bool
    {
        return $this->app->bound(GroupConfigSource::class)
            && $this->app->make(GroupConfigSource::class)->periodHasGroups($periodId);
    }

    private function inUse(): RuleViolationException
    {
        return new RuleViolationException(
            'Klasifikasi hasil sudah dipakai dan tidak dapat dihapus.',
            [new Reason('result_classification_in_use', 'Periode ini sudah punya kelompok atau keputusan sidang. Ubah nama klasifikasi yang ada, jangan menghapusnya.')],
        );
    }

    public static function fmt(float $value): string
    {
        return AssessmentComponentService::fmt($value);
    }
}
