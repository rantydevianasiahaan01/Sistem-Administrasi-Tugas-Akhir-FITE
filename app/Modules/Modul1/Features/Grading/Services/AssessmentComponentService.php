<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Contracts\Configuration\GradingConfigChanged;
use App\Modules\Modul1\Contracts\Configuration\StageRef;
use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Features\Grading\Models\AssessmentComponent;
use App\Modules\Modul1\Features\Grading\Models\ComponentAssessorShare;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Komponen penilaian berpohon (FR-M01-06; Route API v3 §5 `CP/stages/{stage}/assessment-components`).
 *
 * - Komponen diikat per FASE (`assessment_components.phase`, tanpa stage_id), jadi tahap-tahap
 *   pada fase yang sama berbagi satu pohon; `{stage}` di URL menentukan fasenya.
 * - Simpan sekaligus (PUT): pohon yang dikirim menggantikan pohon fase itu. Node ber-`id` diperbarui,
 *   tanpa `id` dibuat, yang tidak dikirim dihapus.
 * - Total bobot tiap tingkat (komponen utama, dan anak dari setiap komponen) harus 100% → 422 beserta
 *   selisihnya (AC2). Porsi penilai per komponen (bila diisi) juga harus 100%.
 * - Komponen daun tanpa porsi penilai mendapat porsi 100% untuk penanggung jawabnya.
 * - Rubrik: larik {label, description?, max_score} (Spesifikasi Kontrak v1.0 §3.5).
 * - Setiap perubahan memicu GradingConfigChanged (listener sinkron Configuration menaikkan versi di
 *   transaksi yang sama, R-16/BR-36). Kelompok yang sudah dibentuk tetap memakai snapshot-nya.
 * - Menghapus komponen ditolak (409) bila periode sudah punya kelompok (snapshot dan nilai Modul 2
 *   merujuk id komponen) atau komponen sudah dinilai (FK score_items).
 */
final class AssessmentComponentService
{
    public const ROLES = ['supervisor', 'examiner_1', 'examiner_2', 'coordinator'];

    public const ROLE_LABELS = [
        'supervisor' => 'Pembimbing', 'examiner_1' => 'Penguji 1', 'examiner_2' => 'Penguji 2', 'coordinator' => 'Koordinator',
    ];

    public const MAX_DEPTH = 3;

    public const MAX_NODES = 100;

    public const MAX_RUBRIC = 30;

    /** @var array<string, string> */
    private array $errors = [];

    /** @var list<array{kind: string, path: string, parent: string|null, total: float, difference: float}> */
    private array $mismatches = [];

    /** @var list<int> */
    private array $seenIds = [];

    private int $count = 0;

    public function __construct(
        private readonly Container $app,
        private readonly Dispatcher $events,
    ) {}

    /**
     * Pohon komponen satu fase, urut id (anak di `children`).
     *
     * @return list<array<string, mixed>>
     */
    public function tree(int $studyProgramId, int $periodId, string $phase): array
    {
        $rows = $this->scoped($studyProgramId, $periodId, $phase)->with('shares')->orderBy('id')->get();

        return $this->build($rows, null);
    }

    /** @param list<array<string, mixed>> $tree */
    public static function total(array $tree): float
    {
        return round(array_sum(array_map(fn (array $n) => (float) $n['weight'], $tree)), 2);
    }

    /**
     * PUT: simpan seluruh pohon fase tahap itu sekaligus.
     *
     * @param  mixed  $components  isi `components` dari permintaan
     * @return list<array<string, mixed>> pohon setelah disimpan
     *
     * @throws WeightTotalException 422 (bentuk, nama, bobot, porsi, rubrik)
     * @throws RuleViolationException 409 (komponen dipakai)
     */
    public function replace(int $studyProgramId, int $periodId, StageRef $stage, mixed $components): array
    {
        $existing = $this->scoped($studyProgramId, $periodId, $stage->phase)->with('shares')->get()->keyBy('id');

        $this->errors = $this->mismatches = $this->seenIds = [];
        $this->count = 0;
        $nodes = $this->normalize($components, 'components', 1, null, $existing);
        if ($this->errors !== []) {
            throw WeightTotalException::from($this->errors, $this->mismatches);
        }

        $before = $this->build($existing->sortKeys()->values(), null);
        if ($this->canonical($nodes) === $this->canonical($before)) {
            return $before; // tidak ada perubahan: versi tidak naik
        }

        $removed = array_values(array_diff($existing->keys()->all(), $this->seenIds));
        if ($removed !== [] && $this->periodHasGroups($periodId)) {
            throw $this->inUse();
        }

        try {
            DB::transaction(function () use ($nodes, $studyProgramId, $periodId, $stage, $existing, $removed) {
                $this->persist($nodes, null, $studyProgramId, $periodId, $stage->phase, $existing);
                if ($removed !== []) {
                    AssessmentComponent::query()->whereKey($removed)->delete();
                }
                $this->events->dispatch(new GradingConfigChanged($studyProgramId, $periodId));
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23503') { // sudah dinilai (score_items Modul 2)
                throw $this->inUse();
            }
            throw $e;
        }

        return $this->tree($studyProgramId, $periodId, $stage->phase);
    }

    /** @return Builder<AssessmentComponent> */
    private function scoped(int $studyProgramId, int $periodId, string $phase): Builder
    {
        return AssessmentComponent::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->where('phase', $phase);
    }

    /**
     * @param  Collection<int, AssessmentComponent>|\Illuminate\Support\Collection<int, AssessmentComponent>  $rows
     * @return list<array<string, mixed>>
     */
    private function build($rows, ?int $parentId): array
    {
        return $rows->filter(fn (AssessmentComponent $c) => $c->parent_id === $parentId)
            ->sortBy('id')
            ->map(fn (AssessmentComponent $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'weight' => (float) $c->weight,
                'responsible_role' => $c->responsible_role,
                'shares' => $c->shares->map(fn (ComponentAssessorShare $s) => [
                    'assessor_role' => $s->assessor_role, 'share' => (float) $s->share,
                ])->values()->all(),
                'rubric' => array_values(array_map(fn (array $r) => [
                    'label' => (string) $r['label'],
                    'description' => isset($r['description']) && $r['description'] !== '' ? (string) $r['description'] : null,
                    'max_score' => (float) $r['max_score'],
                ], $c->rubric ?? [])),
                'children' => $this->build($rows, $c->id),
            ])->values()->all();
    }

    /**
     * Memeriksa dan merapikan satu tingkat pohon; kesalahan dikumpulkan di $this->errors.
     *
     * @param  Collection<int, AssessmentComponent>  $existing
     * @return list<array<string, mixed>>
     */
    private function normalize(mixed $nodes, string $path, int $depth, ?string $parentName, Collection $existing): array
    {
        if ($nodes === null) {
            $nodes = [];
        }
        if (! is_array($nodes) || ! array_is_list($nodes)) {
            $this->errors[$path] = 'Komponen harus berupa daftar.';

            return [];
        }
        if ($nodes !== [] && $depth > self::MAX_DEPTH) {
            $this->errors[$path] = 'Komponen paling dalam '.self::MAX_DEPTH.' tingkat.';

            return [];
        }

        $out = [];
        $names = [];
        $total = 0.0;

        foreach ($nodes as $i => $n) {
            $p = "$path.$i";
            if (! is_array($n)) {
                $this->errors[$p] = 'Komponen tidak valid.';

                continue;
            }
            if (++$this->count > self::MAX_NODES) {
                $this->errors['components'] = 'Paling banyak '.self::MAX_NODES.' komponen per fase.';

                return $out;
            }

            $id = $this->nodeId($n['id'] ?? null, "$p.id", $existing);

            $name = is_string($n['name'] ?? null) ? trim($n['name']) : '';
            $key = mb_strtolower($name);
            if ($name === '') {
                $this->errors["$p.name"] = 'Nama komponen wajib diisi.';
            } elseif (mb_strlen($name) > 150) {
                $this->errors["$p.name"] = 'Nama komponen paling panjang 150 karakter.';
            } elseif (isset($names[$key])) {
                $this->errors["$p.name"] = 'Nama komponen sudah dipakai pada tingkat ini.';
            }
            $names[$key] = true;

            $weight = $n['weight'] ?? null;
            if (! is_numeric($weight) || (float) $weight < 0 || (float) $weight > 100) {
                $this->errors["$p.weight"] = 'Bobot harus angka 0–100.';
                $weight = 0.0;
            }
            $weight = round((float) $weight, 2);
            $total += $weight;

            $role = $n['responsible_role'] ?? null;
            if (! in_array($role, self::ROLES, true)) {
                $this->errors["$p.responsible_role"] = 'Penanggung jawab harus salah satu: '.implode(', ', self::ROLES).'.';
                $role = null;
            }

            $children = $this->normalize($n['children'] ?? [], "$p.children", $depth + 1, $name, $existing);
            $shares = $this->shares($n['shares'] ?? [], "$p.shares", $name);
            if ($shares === [] && $children === [] && $role !== null) {
                $shares = [['assessor_role' => $role, 'share' => 100.0]];
            }

            $out[] = [
                'id' => $id,
                'name' => $name,
                'weight' => $weight,
                'responsible_role' => $role,
                'shares' => $shares,
                'rubric' => $this->rubric($n['rubric'] ?? [], "$p.rubric"),
                'children' => $children,
            ];
        }

        if ($out !== [] && abs($total - 100) > 0.001) {
            $difference = round(100 - $total, 2);
            $label = $parentName === null ? 'komponen utama' : 'subkomponen "'.$parentName.'"';
            $this->errors[$path] = sprintf(
                'Total bobot %s %s%%, %s %s%% dari 100%%.',
                $label, self::fmt($total), $difference > 0 ? 'kurang' : 'lebih', self::fmt(abs($difference)),
            );
            $this->mismatches[] = ['kind' => 'weight', 'path' => $path, 'parent' => $parentName,
                'total' => round($total, 2), 'difference' => $difference];
        }

        return $out;
    }

    /** @param Collection<int, AssessmentComponent> $existing */
    private function nodeId(mixed $id, string $path, Collection $existing): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }
        if (! is_numeric($id) || ! $existing->has((int) $id)) {
            $this->errors[$path] = 'Komponen tidak ditemukan pada fase ini.';

            return null;
        }
        if (in_array((int) $id, $this->seenIds, true)) {
            $this->errors[$path] = 'Komponen yang sama dikirim lebih dari sekali.';

            return null;
        }
        $this->seenIds[] = (int) $id;

        return (int) $id;
    }

    /** @return list<array{assessor_role: string, share: float}> */
    private function shares(mixed $items, string $path, string $name): array
    {
        if ($items === null) {
            return [];
        }
        if (! is_array($items) || ! array_is_list($items)) {
            $this->errors[$path] = 'Porsi penilai harus berupa daftar.';

            return [];
        }

        $out = [];
        $roles = [];
        $sum = 0.0;
        foreach ($items as $j => $s) {
            $role = is_array($s) ? ($s['assessor_role'] ?? null) : null;
            $share = is_array($s) ? ($s['share'] ?? null) : null;
            if (! in_array($role, self::ROLES, true)) {
                $this->errors["$path.$j.assessor_role"] = 'Peran penilai harus salah satu: '.implode(', ', self::ROLES).'.';

                continue;
            }
            if (isset($roles[$role])) {
                $this->errors["$path.$j.assessor_role"] = 'Peran penilai tidak boleh ganda.';

                continue;
            }
            $roles[$role] = true;
            if (! is_numeric($share) || (float) $share <= 0 || (float) $share > 100) {
                $this->errors["$path.$j.share"] = 'Porsi penilai harus lebih dari 0 dan paling besar 100%.';

                continue;
            }
            $share = round((float) $share, 2);
            $sum += $share;
            $out[] = ['assessor_role' => $role, 'share' => $share];
        }

        if ($out !== [] && count($out) === count($items) && abs($sum - 100) > 0.001) {
            $difference = round(100 - $sum, 2);
            $this->errors[$path] = sprintf('Total porsi penilai "%s" %s%%; harus 100%%.', $name, self::fmt($sum));
            $this->mismatches[] = ['kind' => 'share', 'path' => $path, 'parent' => $name,
                'total' => round($sum, 2), 'difference' => $difference];
        }

        usort($out, fn ($a, $b) => array_search($a['assessor_role'], self::ROLES, true) <=> array_search($b['assessor_role'], self::ROLES, true));

        return $out;
    }

    /** @return list<array{label: string, description: string|null, max_score: float}> */
    private function rubric(mixed $items, string $path): array
    {
        if ($items === null) {
            return [];
        }
        if (! is_array($items) || ! array_is_list($items)) {
            $this->errors[$path] = 'Rubrik harus berupa daftar butir.';

            return [];
        }
        if (count($items) > self::MAX_RUBRIC) {
            $this->errors[$path] = 'Paling banyak '.self::MAX_RUBRIC.' butir rubrik per komponen.';

            return [];
        }

        $out = [];
        $labels = [];
        foreach ($items as $j => $r) {
            $r = is_array($r) ? $r : [];
            $label = is_string($r['label'] ?? null) ? trim($r['label']) : '';
            $key = mb_strtolower($label);
            if ($label === '') {
                $this->errors["$path.$j.label"] = 'Label butir rubrik wajib diisi.';
            } elseif (mb_strlen($label) > 150) {
                $this->errors["$path.$j.label"] = 'Label butir rubrik paling panjang 150 karakter.';
            } elseif (isset($labels[$key])) {
                $this->errors["$path.$j.label"] = 'Label butir rubrik tidak boleh ganda.';
            }
            $labels[$key] = true;

            $description = $r['description'] ?? null;
            if ($description !== null && ! is_string($description)) {
                $this->errors["$path.$j.description"] = 'Deskripsi butir rubrik harus berupa teks.';
                $description = null;
            }
            $description = $description === null || trim($description) === '' ? null : trim($description);
            if ($description !== null && mb_strlen($description) > 500) {
                $this->errors["$path.$j.description"] = 'Deskripsi butir rubrik paling panjang 500 karakter.';
            }

            $max = $r['max_score'] ?? null;
            if (! is_numeric($max) || (float) $max <= 0 || (float) $max > 100) {
                $this->errors["$path.$j.max_score"] = 'Skor maksimal butir harus lebih dari 0 dan paling besar 100.';
                $max = 0;
            }

            $out[] = ['label' => $label, 'description' => $description, 'max_score' => round((float) $max, 2)];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @param  Collection<int, AssessmentComponent>  $existing
     */
    private function persist(array $nodes, ?int $parentId, int $studyProgramId, int $periodId, string $phase, Collection $existing): void
    {
        foreach ($nodes as $n) {
            $attrs = [
                'parent_id' => $parentId,
                'name' => $n['name'],
                'weight' => $n['weight'],
                'responsible_role' => $n['responsible_role'],
                'rubric' => $n['rubric'] === [] ? null : $n['rubric'],
            ];

            if ($n['id'] !== null) {
                $component = $existing[$n['id']];
                $component->fill($attrs)->save();
                $component->shares()->delete();
            } else {
                $component = AssessmentComponent::query()->create($attrs + [
                    'study_program_id' => $studyProgramId, 'academic_period_id' => $periodId, 'phase' => $phase,
                ]);
            }

            foreach ($n['shares'] as $s) {
                ComponentAssessorShare::query()->create(['assessment_component_id' => $component->id] + $s);
            }

            $this->persist($n['children'], $component->id, $studyProgramId, $periodId, $phase, $existing);
        }
    }

    /**
     * Bentuk pembanding untuk mendeteksi "tidak ada perubahan".
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array<int, mixed>>
     */
    private function canonical(array $nodes): array
    {
        return array_map(fn (array $n) => [
            $n['id'], $n['name'], round((float) $n['weight'], 2), $n['responsible_role'],
            array_map(fn (array $s) => [$s['assessor_role'], round((float) $s['share'], 2)], $n['shares']),
            array_map(fn (array $r) => [$r['label'], $r['description'], round((float) $r['max_score'], 2)], $n['rubric']),
            $this->canonical($n['children']),
        ], $nodes);
    }

    private function periodHasGroups(int $periodId): bool
    {
        return $this->app->bound(GroupConfigSource::class)
            && $this->app->make(GroupConfigSource::class)->periodHasGroups($periodId);
    }

    private function inUse(): RuleViolationException
    {
        return new RuleViolationException(
            'Komponen penilaian sudah dipakai dan tidak dapat dihapus.',
            [new Reason('assessment_component_in_use', 'Periode ini sudah punya kelompok atau nilai. Ubah nama atau bobot komponen yang ada, jangan menghapusnya.')],
        );
    }

    public static function fmt(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
    }
}
