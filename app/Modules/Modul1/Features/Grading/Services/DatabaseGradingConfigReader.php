<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Services;

use App\Modules\Modul1\Contracts\Grading\GradingConfigReader;
use App\Modules\Modul1\Features\Grading\Models\GradeScale;
use App\Modules\Modul1\Features\Grading\Models\ResultClassification;

/** Bagian penilaian snapshot konfigurasi kelompok (dibaca SnapshotBuilder Configuration; format sama dengan seeder contoh). */
final class DatabaseGradingConfigReader implements GradingConfigReader
{
    public function __construct(private readonly GradingService $grading) {}

    public function forPeriod(int $studyProgramId, int $periodId): array
    {
        return [
            'assessment_components' => $this->grading->components($studyProgramId, $periodId)->map(fn ($c) => [
                'id' => $c->id, 'parent_id' => $c->parent_id, 'phase' => $c->phase, 'name' => $c->name,
                'weight' => (float) $c->weight, 'responsible_role' => $c->responsible_role,
                'assessor_shares' => $c->shares->map(fn ($s) => ['assessor_role' => $s->assessor_role, 'share' => (float) $s->share])->values()->all(),
                'rubric' => $c->rubric ?? [],
            ])->values()->all(),
            'grade_scales' => GradeScale::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
                ->orderByDesc('min_score')->get()->map(fn ($g) => [
                    'letter' => $g->letter, 'grade_point' => (float) $g->grade_point, 'min_score' => (float) $g->min_score,
                    'max_score' => (float) $g->max_score, 'is_min_pass' => $g->is_min_pass, 'is_max_extra_window' => $g->is_max_extra_window,
                ])->values()->all(),
            'result_classifications' => ResultClassification::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
                ->orderBy('order')->get()->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'description' => $r->description, 'order' => $r->order])
                ->values()->all(),
        ];
    }
}
