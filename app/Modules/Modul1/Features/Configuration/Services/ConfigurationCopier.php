<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Salin konfigurasi dari periode lain prodi yang sama (FR-M01-08, Route API POST CP/copy-config): profil/parameter,
 * tahapan + rantai approval + dokumen wajib, syarat kelayakan, komponen nilai + porsi penilai, skala nilai,
 * klasifikasi hasil, dan timeline (tanggal digeser selisih tanggal mulai periode). Tujuan berisi → 409 kecuali overwrite.
 */
final class ConfigurationCopier
{
    private const PERIOD_TABLES = ['eligibility_requirements', 'assessment_components', 'grade_scales', 'result_classifications', 'stages'];

    public function __construct(private readonly PeriodReader $periods) {}

    public function hasContent(int $programId, int $periodId): bool
    {
        if (DB::table('program_configurations')->where('study_program_id', $programId)->where('academic_period_id', $periodId)->exists()) {
            return true;
        }
        foreach (self::PERIOD_TABLES as $t) {
            if (DB::table($t)->where('study_program_id', $programId)->where('academic_period_id', $periodId)->exists()) {
                return true;
            }
        }

        return DB::table('timeline_activities')->where('academic_period_id', $periodId)->exists();
    }

    /** @return array<string, int> jumlah baris tersalin per bagian */
    public function copy(int $programId, int $sourcePeriodId, int $targetPeriodId, bool $overwrite = false): array
    {
        $source = $this->periods->find($sourcePeriodId);
        $target = $this->periods->find($targetPeriodId);
        if ($source === null || $target === null || $source->studyProgramId !== $programId || $target->studyProgramId !== $programId || $source->id === $target->id) {
            throw RuleViolationException::because([new Reason('invalid_source', 'Periode sumber harus periode lain dari prodi yang sama.')]);
        }
        if (! DB::table('program_configurations')->where('study_program_id', $programId)->where('academic_period_id', $sourcePeriodId)->exists()) {
            throw RuleViolationException::because([new Reason('source_empty', 'Periode sumber belum punya konfigurasi.')]);
        }
        if (! $overwrite && $this->hasContent($programId, $targetPeriodId)) {
            throw RuleViolationException::because([new Reason('target_not_empty', 'Periode tujuan sudah berisi konfigurasi. Centang “timpa” untuk mengganti.')]);
        }
        $shiftDays = (int) CarbonImmutable::instance($source->startDate)->diffInDays(CarbonImmutable::instance($target->startDate), false);

        try {
            return DB::transaction(function () use ($programId, $sourcePeriodId, $targetPeriodId, $shiftDays) {
                $this->wipe($programId, $targetPeriodId);

                return $this->duplicate($programId, $sourcePeriodId, $targetPeriodId, $shiftDays);
            });
        } catch (QueryException) {
            throw RuleViolationException::because([new Reason('config_in_use', 'Konfigurasi periode tujuan sudah dipakai (kelompok/penilaian berjalan) sehingga tidak dapat ditimpa.')]);
        }
    }

    private function wipe(int $programId, int $periodId): void
    {
        DB::table('timeline_activities')->where('academic_period_id', $periodId)->delete();
        $stageIds = DB::table('stages')->where('study_program_id', $programId)->where('academic_period_id', $periodId)->pluck('id');
        DB::table('required_documents')->whereIn('stage_id', $stageIds)->delete();
        DB::table('stage_approval_steps')->whereIn('stage_id', $stageIds)->delete();
        $componentIds = DB::table('assessment_components')->where('study_program_id', $programId)->where('academic_period_id', $periodId)->pluck('id');
        DB::table('component_assessor_shares')->whereIn('assessment_component_id', $componentIds)->delete();
        DB::table('assessment_components')->whereIn('id', $componentIds)->whereNotNull('parent_id')->delete();
        foreach (self::PERIOD_TABLES as $t) {
            DB::table($t)->where('study_program_id', $programId)->where('academic_period_id', $periodId)->delete();
        }
        DB::table('program_configurations')->where('study_program_id', $programId)->where('academic_period_id', $periodId)->delete();
    }

    /** @return array<string, int> */
    private function duplicate(int $programId, int $from, int $to, int $shiftDays): array
    {
        $now = now();
        $scope = fn (string $t) => DB::table($t)->where('study_program_id', $programId)->where('academic_period_id', $from)->orderBy('id')->get();
        $clone = fn (object $row, array $over = []) => array_merge(collect((array) $row)->except(['id'])->all(), $over);
        $count = [];

        $cfg = DB::table('program_configurations')->where('study_program_id', $programId)->where('academic_period_id', $from)->first();
        DB::table('program_configurations')->insert($clone($cfg, ['academic_period_id' => $to, 'version' => 1, 'created_at' => $now, 'updated_at' => $now]));

        $stageMap = [];
        foreach ($scope('stages') as $s) {
            $stageMap[$s->id] = DB::table('stages')->insertGetId($clone($s, ['academic_period_id' => $to, 'parent_stage_id' => null, 'created_at' => $now, 'updated_at' => $now]));
            foreach (DB::table('stage_approval_steps')->where('stage_id', $s->id)->get() as $st) {
                DB::table('stage_approval_steps')->insert($clone($st, ['stage_id' => $stageMap[$s->id], 'created_at' => $now, 'updated_at' => $now]));
            }
            foreach (DB::table('required_documents')->where('stage_id', $s->id)->get() as $d) {
                DB::table('required_documents')->insert($clone($d, ['stage_id' => $stageMap[$s->id], 'created_at' => $now, 'updated_at' => $now]));
            }
        }
        // Sub-tahap: induk dipetakan ke tahap salinannya.
        foreach ($scope('stages') as $s) {
            if (($s->parent_stage_id ?? null) !== null && isset($stageMap[$s->parent_stage_id])) {
                DB::table('stages')->where('id', $stageMap[$s->id])->update(['parent_stage_id' => $stageMap[$s->parent_stage_id]]);
            }
        }
        $count['stages'] = count($stageMap);

        foreach (['eligibility_requirements', 'grade_scales', 'result_classifications'] as $t) {
            $rows = $scope($t);
            foreach ($rows as $r) {
                DB::table($t)->insert($clone($r, ['academic_period_id' => $to, 'created_at' => $now, 'updated_at' => $now]));
            }
            $count[$t] = $rows->count();
        }

        $compMap = [];
        $components = $scope('assessment_components');
        foreach ($components->sortBy(fn ($c) => $c->parent_id === null ? 0 : 1) as $c) {
            $compMap[$c->id] = DB::table('assessment_components')->insertGetId($clone($c, ['academic_period_id' => $to,
                'parent_id' => $c->parent_id !== null ? $compMap[$c->parent_id] : null, 'created_at' => $now, 'updated_at' => $now]));
        }
        foreach (DB::table('component_assessor_shares')->whereIn('assessment_component_id', array_keys($compMap))->get() as $sh) {
            DB::table('component_assessor_shares')->insert($clone($sh, ['assessment_component_id' => $compMap[$sh->assessment_component_id]]));
        }
        $count['assessment_components'] = count($compMap);

        $shift = fn ($v) => $v === null ? null : CarbonImmutable::parse($v)->addDays($shiftDays)->toIso8601String();
        $acts = DB::table('timeline_activities')->where('academic_period_id', $from)->orderBy('id')->get();
        foreach ($acts as $a) {
            DB::table('timeline_activities')->insert($clone($a, ['academic_period_id' => $to, 'stage_id' => $a->stage_id !== null ? ($stageMap[$a->stage_id] ?? null) : null,
                'normal_open_at' => $shift($a->normal_open_at), 'normal_close_at' => $shift($a->normal_close_at),
                'extra_open_at' => $shift($a->extra_open_at), 'extra_close_at' => $shift($a->extra_close_at), 'created_at' => $now, 'updated_at' => $now]));
        }
        $count['timeline_activities'] = $acts->count();

        return $count;
    }
}
