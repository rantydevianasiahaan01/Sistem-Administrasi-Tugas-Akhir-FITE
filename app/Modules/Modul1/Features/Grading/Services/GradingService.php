<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Contracts\Configuration\GradingConfigChanged;
use App\Modules\Modul1\Features\Grading\Models\AssessmentComponent;
use App\Modules\Modul1\Features\Grading\Models\ComponentAssessorShare;
use App\Modules\Modul1\Features\Grading\Models\GradeScale;
use App\Modules\Modul1\Features\Grading\Models\ResultClassification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Konfigurasi penilaian prodi per periode (FR-M01-06 komponen nilai berpohon, bobot, porsi penilai, rubrik;
 * FR-M01-07 skala nilai dan klasifikasi hasil). Setiap perubahan memicu GradingConfigChanged → versi konfigurasi naik,
 * sehingga kelompok baru memakai snapshot terbaru (kelompok lama tetap pada snapshot-nya).
 */
final class GradingService
{
    public const ROLES = ['supervisor' => 'Pembimbing', 'examiner_1' => 'Penguji 1', 'examiner_2' => 'Penguji 2', 'coordinator' => 'Koordinator TA'];

    public const PHASES = ['ta_1' => 'TA-I', 'ta_2' => 'TA-II'];

    /** @return Collection<int, AssessmentComponent> */
    public function components(int $programId, int $periodId, ?string $phase = null): Collection
    {
        return AssessmentComponent::query()->with('shares')->where('study_program_id', $programId)->where('academic_period_id', $periodId)
            ->when($phase, fn ($q) => $q->where('phase', $phase))->orderBy('id')->get();
    }

    /**
     * Simpan satu komponen (baru atau ubah).
     *
     * @param array{name:string, weight:mixed, responsible_role:string, parent_id?:?int, shares: list<array{assessor_role:string, share:mixed}>,
     *              rubric: list<array{label:string, description?:?string, max_score:mixed}>} $data
     */
    public function saveComponent(int $programId, int $periodId, string $phase, array $data, ?int $id = null): AssessmentComponent
    {
        $errors = [];
        if (! array_key_exists($phase, self::PHASES)) {
            $errors['phase'] = 'Fase tidak dikenal.';
        }
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = 'Nama komponen wajib diisi.';
        }
        $weight = $this->number($data['weight'] ?? null);
        if ($weight === null || $weight <= 0 || $weight > 100) {
            $errors['weight'] = 'Bobot 0–100 (lebih dari 0).';
        }
        $role = (string) ($data['responsible_role'] ?? '');
        if (! array_key_exists($role, self::ROLES)) {
            $errors['responsible_role'] = 'Pilih penanggung jawab.';
        }
        $parentId = isset($data['parent_id']) && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null;
        if ($parentId !== null) {
            $parent = AssessmentComponent::query()->where('study_program_id', $programId)->where('academic_period_id', $periodId)->find($parentId);
            if ($parent === null || $parent->phase !== $phase || $parent->id === $id) {
                $errors['parent_id'] = 'Induk komponen tidak valid.';
            } elseif ($parent->parent_id !== null) {
                $errors['parent_id'] = 'Komponen hanya dua tingkat (induk dan sub-komponen).';
            }
        }
        $shares = [];
        foreach ((array) ($data['shares'] ?? []) as $s) {
            $r = (string) ($s['assessor_role'] ?? '');
            $v = $this->number($s['share'] ?? null);
            if ($r === '' && $v === null) {
                continue;
            }
            if (! array_key_exists($r, self::ROLES) || $v === null || $v < 0 || $v > 100) {
                $errors['shares'] = 'Setiap porsi penilai butuh peran dan angka 0–100.';
                break;
            }
            if (isset($shares[$r])) {
                $errors['shares'] = 'Peran penilai tidak boleh ganda.';
                break;
            }
            $shares[$r] = $v;
        }
        if ($shares === [] && ! isset($errors['shares']) && array_key_exists($role, self::ROLES)) {
            $shares[$role] = 100.0; // bawaan: penanggung jawab menilai penuh
        }
        if ($shares !== [] && abs(array_sum($shares) - 100) > 0.01) {
            $errors['shares'] = 'Total porsi penilai harus 100% (sekarang '.$this->fmt(array_sum($shares)).'%).';
        }
        $rubric = [];
        foreach ((array) ($data['rubric'] ?? []) as $c) {
            $label = trim((string) ($c['label'] ?? ''));
            $max = $this->number($c['max_score'] ?? null);
            if ($label === '' && $max === null) {
                continue;
            }
            if ($label === '' || $max === null || $max <= 0 || $max > 100) {
                $errors['rubric'] = 'Setiap kriteria rubrik butuh nama dan skor maksimum 1–100.';
                break;
            }
            $rubric[] = ['label' => mb_substr($label, 0, 120), 'description' => trim((string) ($c['description'] ?? '')) ?: null, 'max_score' => $max];
        }
        if ($rubric !== [] && ! isset($errors['rubric']) && abs(array_sum(array_column($rubric, 'max_score')) - 100) > 0.01) {
            $errors['rubric'] = 'Total skor maksimum rubrik harus 100 (sekarang '.$this->fmt(array_sum(array_column($rubric, 'max_score'))).').';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($programId, $periodId, $phase, $name, $weight, $role, $parentId, $shares, $rubric, $id) {
            $c = $id !== null
                ? AssessmentComponent::query()->where('study_program_id', $programId)->where('academic_period_id', $periodId)->findOrFail($id)
                : new AssessmentComponent(['study_program_id' => $programId, 'academic_period_id' => $periodId, 'phase' => $phase]);
            $c->forceFill(['name' => $name, 'weight' => $weight, 'responsible_role' => $role, 'parent_id' => $parentId,
                'rubric' => $rubric === [] ? null : $rubric])->save();
            ComponentAssessorShare::query()->where('assessment_component_id', $c->id)->delete();
            foreach ($shares as $r => $v) {
                ComponentAssessorShare::query()->create(['assessment_component_id' => $c->id, 'assessor_role' => $r, 'share' => $v]);
            }
            event(new GradingConfigChanged($programId, $periodId));

            return $c->load('shares');
        });
    }

    public function deleteComponent(int $programId, int $periodId, int $id): void
    {
        $c = AssessmentComponent::query()->where('study_program_id', $programId)->where('academic_period_id', $periodId)->findOrFail($id);
        try {
            DB::transaction(function () use ($c) {
                AssessmentComponent::query()->where('parent_id', $c->id)->each(function (AssessmentComponent $child) {
                    $child->shares()->delete();
                    $child->delete();
                });
                $c->shares()->delete();
                $c->delete();
            });
        } catch (QueryException) {
            throw RuleViolationException::because([new Reason('component_in_use', 'Komponen sudah dipakai lembar nilai sidang sehingga tidak dapat dihapus. Ubah bobotnya bila perlu.')]);
        }
        event(new GradingConfigChanged($programId, $periodId));
    }

    /**
     * Ringkasan keabsahan konfigurasi per fase (tampil di halaman; dipakai juga tes).
     *
     * @return list<array{ok:bool, message:string}>
     */
    public function checks(int $programId, int $periodId, string $phase): array
    {
        $all = $this->components($programId, $periodId, $phase);
        $out = [];
        $top = $all->whereNull('parent_id');
        if ($top->isEmpty()) {
            return [['ok' => false, 'message' => 'Belum ada komponen nilai fase '.self::PHASES[$phase].'.']];
        }
        $sum = (float) $top->sum(fn ($c) => (float) $c->weight);
        $out[] = ['ok' => abs($sum - 100) <= 0.01, 'message' => 'Total bobot komponen utama: '.$this->fmt($sum).'%'];
        foreach ($top as $p) {
            $kids = $all->where('parent_id', $p->id);
            if ($kids->isNotEmpty()) {
                $s = (float) $kids->sum(fn ($c) => (float) $c->weight);
                $out[] = ['ok' => abs($s - 100) <= 0.01, 'message' => "Sub-komponen {$p->name}: ".$this->fmt($s).'%'];
            }
        }

        return $out;
    }

    /**
     * Ganti seluruh skala nilai (FR-M01-07): huruf unik, 0–100 tanpa celah/tumpang tindih, tepat satu batas lulus minimum.
     *
     * @param  list<array{letter:string, grade_point:mixed, min_score:mixed, max_score:mixed, is_min_pass?:bool, is_max_extra_window?:bool}>  $rows
     */
    public function saveScales(int $programId, int $periodId, array $rows): void
    {
        $clean = [];
        foreach ($rows as $i => $r) {
            $letter = strtoupper(trim((string) ($r['letter'] ?? '')));
            $gp = $this->number($r['grade_point'] ?? null);
            $min = $this->number($r['min_score'] ?? null);
            $max = $this->number($r['max_score'] ?? null);
            if ($letter === '' && $gp === null && $min === null && $max === null) {
                continue;
            }
            if ($letter === '' || $gp === null || $gp < 0 || $gp > 4 || $min === null || $max === null || $min < 0 || $max > 100 || $min > $max) {
                throw ValidationException::withMessages(['scales' => 'Baris '.($i + 1).': isi huruf, bobot 0–4, dan rentang 0–100 (min ≤ maks).']);
            }
            $clean[] = ['letter' => $letter, 'grade_point' => $gp, 'min_score' => $min, 'max_score' => $max,
                'is_min_pass' => (bool) ($r['is_min_pass'] ?? false), 'is_max_extra_window' => (bool) ($r['is_max_extra_window'] ?? false)];
        }
        if ($clean === []) {
            throw ValidationException::withMessages(['scales' => 'Isi minimal satu baris skala nilai.']);
        }
        if (count(array_unique(array_column($clean, 'letter'))) !== count($clean)) {
            throw ValidationException::withMessages(['scales' => 'Huruf nilai tidak boleh ganda.']);
        }
        if (count(array_filter($clean, fn ($r) => $r['is_min_pass'])) !== 1) {
            throw ValidationException::withMessages(['scales' => 'Tandai tepat satu huruf sebagai batas lulus minimum.']);
        }
        $sorted = $clean;
        usort($sorted, fn ($a, $b) => $a['min_score'] <=> $b['min_score']);
        if (abs($sorted[0]['min_score']) > 0.001 || abs(end($sorted)['max_score'] - 100) > 0.001) {
            throw ValidationException::withMessages(['scales' => 'Skala harus mencakup 0 sampai 100.']);
        }
        for ($i = 1; $i < count($sorted); $i++) {
            $prev = $sorted[$i - 1];
            $cur = $sorted[$i];
            if ($cur['min_score'] <= $prev['max_score']) {
                throw ValidationException::withMessages(['scales' => "Rentang {$prev['letter']} dan {$cur['letter']} tumpang tindih."]);
            }
            if ($cur['min_score'] - $prev['max_score'] > 0.011) {
                throw ValidationException::withMessages(['scales' => "Ada celah nilai antara {$prev['letter']} ({$this->fmt($prev['max_score'])}) dan {$cur['letter']} ({$this->fmt($cur['min_score'])})."]);
            }
        }

        DB::transaction(function () use ($programId, $periodId, $clean) {
            GradeScale::query()->where('study_program_id', $programId)->where('academic_period_id', $periodId)->delete();
            foreach ($clean as $r) {
                GradeScale::query()->create($r + ['study_program_id' => $programId, 'academic_period_id' => $periodId]);
            }
        });
        event(new GradingConfigChanged($programId, $periodId));
    }

    /** @param list<array{id?:?int, name:string, description?:?string}> $rows urutan baris = urutan tampil */
    public function saveClassifications(int $programId, int $periodId, array $rows): void
    {
        $clean = [];
        foreach ($rows as $r) {
            $name = trim((string) ($r['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $clean[] = ['id' => isset($r['id']) && $r['id'] !== '' ? (int) $r['id'] : null, 'name' => mb_substr($name, 0, 120),
                'description' => trim((string) ($r['description'] ?? '')) ?: null];
        }
        if ($clean === []) {
            throw ValidationException::withMessages(['classifications' => 'Isi minimal satu klasifikasi hasil.']);
        }
        if (count(array_unique(array_map('mb_strtolower', array_column($clean, 'name')))) !== count($clean)) {
            throw ValidationException::withMessages(['classifications' => 'Nama klasifikasi tidak boleh ganda.']);
        }
        DB::transaction(function () use ($programId, $periodId, $clean) {
            $keep = array_values(array_filter(array_column($clean, 'id')));
            ResultClassification::query()->where('study_program_id', $programId)->where('academic_period_id', $periodId)
                ->whereNotIn('id', $keep)->delete();
            // Hindari bentrok UNIQUE nama saat menukar urutan/nama: beri nama sementara dulu.
            ResultClassification::query()->whereIn('id', $keep)->update(['name' => DB::raw("'~' || id")]);
            foreach ($clean as $i => $r) {
                $row = $r['id'] ? ResultClassification::query()->find($r['id']) : null;
                $row ??= new ResultClassification(['study_program_id' => $programId, 'academic_period_id' => $periodId]);
                $row->forceFill(['name' => $r['name'], 'description' => $r['description'], 'order' => $i + 1])->save();
            }
        });
        event(new GradingConfigChanged($programId, $periodId));
    }

    private function number(mixed $v): ?float
    {
        $v = str_replace(',', '.', trim((string) $v));

        return $v !== '' && is_numeric($v) ? round((float) $v, 2) : null;
    }

    private function fmt(float $v): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
    }
}
