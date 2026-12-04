<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Services;

use App\Modules\Modul1\Contracts\Grading\GradingConfigReader;
use App\Modules\Modul1\Features\Grading\Models\AssessmentComponent;
use App\Modules\Modul1\Features\Grading\Models\ComponentAssessorShare;
use Illuminate\Support\Facades\DB;

/**
 * Kontrak internal GradingConfigReader (dipakai SnapshotBuilder Configuration saat kelompok dibentuk).
 * Bentuk larik mengikuti yang dibaca SnapshotConfigurationReader:
 * - assessment_components: {id, parent_id, phase, name, weight, responsible_role,
 *   assessor_shares: [{assessor_role, share}], rubric: [{label, description, max_score}]}, urut fase lalu id
 *   (induk selalu sebelum anaknya).
 * - grade_scales: {letter, grade_point, min_score, max_score, is_min_pass, is_max_extra_window}, urut skor turun.
 * - result_classifications: {id, name, description, order}, urut `order`.
 * Skala nilai dan klasifikasi dibaca apa adanya dari tabel; pengelolaannya FR-M01-07 (Sprint 6).
 */
final class DatabaseGradingConfigReader implements GradingConfigReader
{
    public function forPeriod(int $studyProgramId, int $periodId): array
    {
        $components = AssessmentComponent::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->with('shares')
            ->orderBy('phase')->orderBy('id')
            ->get();

        return [
            'assessment_components' => $this->parentsFirst($components->map(fn (AssessmentComponent $c) => [
                'id' => $c->id,
                'parent_id' => $c->parent_id,
                'phase' => $c->phase,
                'name' => $c->name,
                'weight' => (float) $c->weight,
                'responsible_role' => $c->responsible_role,
                'assessor_shares' => $c->shares->map(fn (ComponentAssessorShare $s) => [
                    'assessor_role' => $s->assessor_role, 'share' => (float) $s->share,
                ])->values()->all(),
                'rubric' => array_values(array_map(fn (array $r) => [
                    'label' => (string) $r['label'],
                    'description' => isset($r['description']) ? (string) $r['description'] : null,
                    'max_score' => (float) $r['max_score'],
                ], $c->rubric ?? [])),
            ])->values()->all()),

            'grade_scales' => DB::table('grade_scales')
                ->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
                ->orderByDesc('min_score')->get()
                ->map(fn ($g) => [
                    'letter' => $g->letter,
                    'grade_point' => (float) $g->grade_point,
                    'min_score' => (float) $g->min_score,
                    'max_score' => (float) $g->max_score,
                    'is_min_pass' => (bool) $g->is_min_pass,
                    'is_max_extra_window' => (bool) $g->is_max_extra_window,
                ])->values()->all(),

            'result_classifications' => DB::table('result_classifications')
                ->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
                ->orderBy('order')->orderBy('id')->get()
                ->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'name' => $r->name,
                    'description' => $r->description,
                    'order' => (int) $r->order,
                ])->values()->all(),
        ];
    }

    /**
     * Komponen yang dipindah ke induk ber-id lebih besar tetap diletakkan setelah induknya.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function parentsFirst(array $rows): array
    {
        $out = [];
        $placed = [];
        while ($rows !== []) {
            $rest = [];
            foreach ($rows as $r) {
                if ($r['parent_id'] === null || isset($placed[$r['parent_id']])) {
                    $out[] = $r;
                    $placed[$r['id']] = true;
                } else {
                    $rest[] = $r;
                }
            }
            if (count($rest) === count($rows)) { // induk di luar data (tidak mungkin karena FK): jangan berputar
                return [...$out, ...$rest];
            }
            $rows = $rest;
        }

        return $out;
    }
}
