<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Modules\Modul1\Features\Configuration\Models\StageApprovalStep;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Template tahapan/milestone dan rantai approval (FR-M01-02, UC-M01-02, UC-M01-04; T4-34).
 * Setiap perubahan menaikkan version konfigurasi prodi-periode (R-16).
 * Tidak ada langkah Kaprodi: approver hanya supervisor (Pembimbing) atau coordinator.
 */
final class StageService
{
    public function __construct(
        private readonly ConfigurationVersion $version,
        private readonly GroupConfigSource $groups,
    ) {}

    /** @return Collection<int, Stage> urut `order`, beserta langkah approval */
    public function list(int $studyProgramId, int $periodId): Collection
    {
        return Stage::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->with('approvalSteps')
            ->orderBy('order')
            ->get();
    }

    /**
     * @param  array{name:string, phase:string, mode:string, approval_steps?:list<string>, parent_stage_id?:int|null}  $data
     */
    public function create(int $studyProgramId, int $periodId, array $data): Stage
    {
        $this->version->assertProfileExists($studyProgramId, $periodId);

        return DB::transaction(function () use ($studyProgramId, $periodId, $data): Stage {
            $this->assertNameFree($studyProgramId, $periodId, $data['name']);
            $parent = $data['parent_stage_id'] ?? null;
            if ($parent !== null && ! Stage::query()->whereKey($parent)->where('study_program_id', $studyProgramId)
                ->where('academic_period_id', $periodId)->whereNull('parent_stage_id')->exists()) {
                throw ValidationException::withMessages(['parent_stage_id' => 'Tahap induk harus tahap utama periode ini.']);
            }

            // PostgreSQL menolak FOR UPDATE bersama fungsi agregat (0A000), jadi baris dikunci
            // lewat SELECT biasa lalu nilai maksimum dihitung di PHP.
            $next = (int) Stage::query()
                ->where('study_program_id', $studyProgramId)
                ->where('academic_period_id', $periodId)
                ->lockForUpdate()
                ->pluck('order')
                ->max() + 1;

            $stage = Stage::query()->create([
                'study_program_id' => $studyProgramId,
                'academic_period_id' => $periodId,
                'name' => trim($data['name']),
                'order' => $next,
                'phase' => $data['phase'],
                'mode' => $data['mode'],
                'is_active' => true,
                'parent_stage_id' => $parent,
                'prerequisite' => self::teks($data['prerequisite'] ?? null, 200),
            ]);

            if ($data['mode'] === 'approval_chain') {
                $this->writeSteps($stage, $data['approval_steps'] ?? ['supervisor', 'coordinator']);
            }

            $this->version->bump($studyProgramId, $periodId);

            return $stage->load('approvalSteps');
        });
    }

    /** Teks bebas syarat dimulai: HTML dibuang, spasi dirapikan, kosong menjadi null. */
    private static function teks(?string $v, int $maks): ?string
    {
        $v = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $v)));

        return $v === '' ? null : mb_substr($v, 0, $maks);
    }

    /** @param array{name?:string, phase?:string, mode?:string, prerequisite?:?string} $data */
    public function update(Stage $stage, array $data): Stage
    {
        return DB::transaction(function () use ($stage, $data): Stage {
            $modeChanged = false;
            if (isset($data['name']) && trim($data['name']) !== $stage->name) {
                $this->assertNameFree($stage->study_program_id, $stage->academic_period_id, $data['name'], $stage->id);
                $stage->name = trim($data['name']);
            }
            if (isset($data['phase'])) {
                $stage->phase = $data['phase'];
            }
            if (array_key_exists('prerequisite', $data)) {
                $stage->prerequisite = self::teks($data['prerequisite'], 200);
            }
            if (isset($data['mode']) && $data['mode'] !== $stage->mode) {
                $modeChanged = true;
                $stage->mode = $data['mode'];
                if ($data['mode'] === 'timeline_only') {
                    StageApprovalStep::query()->where('stage_id', $stage->id)->delete();
                } else {
                    $this->writeSteps($stage, ['supervisor', 'coordinator']);
                }
            }

            if ($stage->isDirty() || $modeChanged) {
                $stage->save();
                $this->version->bump($stage->study_program_id, $stage->academic_period_id);
            }

            return $stage->load('approvalSteps');
        });
    }

    /**
     * Syarat kesiapan maju per tahap utama (12 Des 2026): minimum MoM disetujui (per mahasiswa) dan minimum LA mingguan
     * tervalidasi (per kelompok). Dibaca langsung oleh kesiapan maju, jadi berlaku untuk semua kelompok periode itu.
     *
     * @throws ValidationException
     */
    public function setMinimums(Stage $stage, ?int $mom, int $la): Stage // $mom null = minimum bawaan profil prodi
    {
        $errors = [];
        if ($mom !== null && ($mom < 0 || $mom > 50)) {
            $errors['min_mom'] = 'Minimum MoM 0–50.';
        }
        if ($la < 1 || $la > 30) {
            $errors['min_la'] = 'Minimum LA mingguan 1–30.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
        $stage->forceFill(['min_mom' => $mom, 'min_la' => $la])->save();

        return $stage;
    }

    /** Menonaktifkan/mengaktifkan tahap (ERD [D4]): tahap yang sudah dirujuk tidak dihapus. */
    public function setActive(Stage $stage, bool $active): Stage
    {
        return DB::transaction(function () use ($stage, $active): Stage {
            if ($stage->is_active !== $active) {
                $stage->is_active = $active;
                $stage->save();
                $this->version->bump($stage->study_program_id, $stage->academic_period_id);
            }

            return $stage->load('approvalSteps');
        });
    }

    /**
     * Hapus hanya bila belum dipakai. Dipakai = snapshot kelompok mana pun memuat tahap ini, atau ada data yang
     * merujuknya (dokumen wajib, timeline, file). Tahap yang ditambah setelah kelompok terbentuk tetap dapat dihapus.
     */
    public function delete(Stage $stage): void
    {
        if (Stage::query()->where('parent_stage_id', $stage->id)->exists()) {
            throw new RuleViolationException('Tahap masih punya sub-tahap.', [new Reason('stage_has_children', 'Hapus sub-tahapnya lebih dulu.')]);
        }
        if ($this->groups->stageInSnapshots($stage->academic_period_id, $stage->id)
            || RequiredDocument::query()->where('stage_id', $stage->id)->exists()) { // DEF-M01-003
            throw $this->inUse();
        }

        try {
            DB::transaction(function () use ($stage): void {
                StageApprovalStep::query()->where('stage_id', $stage->id)->delete();
                $stage->delete();
                $this->resequence($stage->study_program_id, $stage->academic_period_id);
                $this->version->bump($stage->study_program_id, $stage->academic_period_id);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23503') { // masih dirujuk tabel lain
                throw $this->inUse();
            }
            throw $e;
        }
    }

    /**
     * Mengurutkan ulang tahap. stage_ids harus berisi tepat semua tahap prodi-periode.
     * Constraint urutan unik bersifat DEFERRABLE, jadi ditunda sampai commit.
     *
     * @param  list<int>  $stageIds
     */
    public function reorder(int $studyProgramId, int $periodId, array $stageIds): void
    {
        DB::transaction(function () use ($studyProgramId, $periodId, $stageIds): void {
            $existing = Stage::query()
                ->where('study_program_id', $studyProgramId)
                ->where('academic_period_id', $periodId)
                ->lockForUpdate()
                ->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();

            $given = array_map('intval', $stageIds);
            $sorted = $given;
            sort($sorted);
            if ($sorted !== $existing) {
                throw ValidationException::withMessages([
                    'stage_ids' => 'Daftar tahap harus memuat semua tahap periode ini tepat satu kali.',
                ]);
            }

            DB::statement('SET CONSTRAINTS stages_program_period_order_unique DEFERRED');
            foreach ($given as $i => $id) {
                Stage::query()->whereKey($id)->update(['order' => $i + 1, 'updated_at' => now()]);
            }
            $this->version->bump($studyProgramId, $periodId);
        });
    }

    /** @param list<string> $roles urutan langkah, mis. ['supervisor', 'coordinator'] */
    public function setApprovalSteps(Stage $stage, array $roles): Stage
    {
        if ($stage->mode !== 'approval_chain') {
            throw ValidationException::withMessages([
                'steps' => 'Rantai approval hanya untuk tahap bermode Rantai approval. Ubah mode tahap lebih dulu.',
            ]);
        }

        return DB::transaction(function () use ($stage, $roles): Stage {
            $this->writeSteps($stage, $roles);
            $this->version->bump($stage->study_program_id, $stage->academic_period_id);

            return $stage->load('approvalSteps');
        });
    }

    /** @param list<string> $roles */
    private function writeSteps(Stage $stage, array $roles): void
    {
        if ($roles === []) {
            throw ValidationException::withMessages(['steps' => 'Rantai approval wajib diisi minimal satu langkah.']);
        }

        StageApprovalStep::query()->where('stage_id', $stage->id)->delete();
        foreach (array_values($roles) as $i => $role) {
            StageApprovalStep::query()->create([
                'stage_id' => $stage->id,
                'step_order' => $i + 1,
                'approver_role' => $role,
            ]);
        }
    }

    private function assertNameFree(int $programId, int $periodId, string $name, ?int $exceptId = null): void
    {
        $taken = Stage::query()
            ->where('study_program_id', $programId)
            ->where('academic_period_id', $periodId)
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->when($exceptId, fn ($q) => $q->where('id', '<>', $exceptId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['name' => 'Nama tahap sudah dipakai di periode ini.']);
        }
    }

    private function resequence(int $programId, int $periodId): void
    {
        DB::statement('SET CONSTRAINTS stages_program_period_order_unique DEFERRED');
        $ids = Stage::query()
            ->where('study_program_id', $programId)
            ->where('academic_period_id', $periodId)
            ->orderBy('order')->pluck('id');
        foreach ($ids as $i => $id) {
            Stage::query()->whereKey($id)->update(['order' => $i + 1]);
        }
    }

    private function inUse(): RuleViolationException
    {
        return new RuleViolationException(
            'Tahap sudah dipakai dan tidak dapat dihapus.',
            [new Reason('stage_in_use', 'Tahap sudah dirujuk kelompok atau data lain. Nonaktifkan tahap ini sebagai gantinya.')],
        );
    }
}
