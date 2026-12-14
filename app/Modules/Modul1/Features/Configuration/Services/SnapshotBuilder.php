<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Contracts\Configuration\SnapshotPayload;
use App\Modules\Modul1\Contracts\Grading\GradingConfigReader;
use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Shared\Support\RequestMemo;
use Illuminate\Contracts\Container\Container;

/**
 * Menyusun isi ta_groups.config_snapshot saat kelompok dibentuk (BR-36; Rancangan Skema
 * Konfigurasi v2.0 §5.2). Isi: {version, parameters, stages[+approval_steps], required_documents,
 * assessment_components[+assessor_shares], grade_scales, result_classifications}.
 * Hanya baris is_active = true. Id asli disimpan agar files.stage_id dan
 * document_submissions.required_document_id tetap dapat dirujuk.
 */
final class SnapshotBuilder implements ConfigurationSnapshotBuilder
{
    public function __construct(
        private readonly ProfileService $profiles,
        private readonly Container $app,
        private readonly RequestMemo $memo,
    ) {}

    /** Dibangun sekali per request (memo dikosongkan otomatis setiap ada penulisan ke basis data). */
    public function current(int $studyProgramId, int $periodId): SnapshotPayload
    {
        return $this->memo->remember("config.current.$studyProgramId.$periodId", fn () => $this->build($studyProgramId, $periodId));
    }

    private function build(int $studyProgramId, int $periodId): SnapshotPayload
    {
        $config = $this->profiles->find($studyProgramId, $periodId);
        if ($config === null) {
            throw ConfigurationVersion::profileMissing();
        }

        $stages = Stage::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->where('is_active', true)
            ->with('approvalSteps')
            ->orderBy('order')
            ->get();

        $documents = RequiredDocument::query()
            ->whereIn('stage_id', $stages->pluck('id'))
            ->where('is_active', true)
            ->orderBy('stage_id')->orderBy('id')
            ->get();

        $grading = ['assessment_components' => [], 'grade_scales' => [], 'result_classifications' => []];
        if ($this->app->bound(GradingConfigReader::class)) { // fitur Grading tersedia Sprint 5
            $grading = array_merge($grading, $this->app->make(GradingConfigReader::class)->forPeriod($studyProgramId, $periodId));
        }

        return new SnapshotPayload($config->version, [
            'version' => $config->version,
            'parameters' => $config->parameters,
            'stages' => $stages->map(fn (Stage $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'order' => $s->order,
                'phase' => $s->phase,
                'mode' => $s->mode,
                'approval_steps' => $s->mode === 'approval_chain'
                    ? $s->approvalSteps->pluck('approver_role')->values()->all()
                    : [],
            ])->values()->all(),
            'required_documents' => $documents->map(fn (RequiredDocument $d) => [
                'id' => $d->id,
                'stage_id' => $d->stage_id,
                'name' => $d->name,
                'allowed_formats' => $d->allowed_formats,
                'max_size_mb' => $d->max_size_mb,
                'scope' => $d->scope,
                'is_required' => $d->is_required,
                'turnitin_limit' => $d->turnitin_limit,
                'genai_limit' => $d->genai_limit,
            ])->values()->all(),
            'assessment_components' => array_values($grading['assessment_components']),
            'grade_scales' => array_values($grading['grade_scales']),
            'result_classifications' => array_values($grading['result_classifications']),
        ]);
    }
}
