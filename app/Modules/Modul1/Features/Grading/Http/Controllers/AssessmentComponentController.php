<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Http\Controllers;

use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\StageRef;
use App\Modules\Modul1\Features\Grading\Http\Requests\UpdateAssessmentComponentsRequest;
use App\Modules\Modul1\Features\Grading\Services\AssessmentComponentService;
use App\Modules\Modul1\Features\Grading\Services\GradingScope;
use App\Modules\Modul1\Features\Grading\Services\WeightTotalException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Komponen penilaian per tahap (FR-M01-06; Route API v3 §5). */
final class AssessmentComponentController extends Controller
{
    public function __construct(
        private readonly GradingScope $scope,
        private readonly AssessmentComponentService $components,
    ) {}

    /** GET CP/stages/{stage}/assessment-components — Koordinator prodi, BAAF. */
    public function index(Request $request, int $studyProgram, int $period, int $stage): JsonResponse
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);
        $ref = $this->scope->stage($period, $stage);

        $tree = $this->components->tree($studyProgram, $period, $ref->phase);

        return response()->json(['data' => $this->payload($ref, $tree, $request->user(), $studyProgram)]);
    }

    /**
     * PUT CP/stages/{stage}/assessment-components — Koordinator prodi. Simpan sekaligus;
     * total ≠ 100% = 422 dengan `mismatches` (selisih per tingkat).
     */
    public function update(UpdateAssessmentComponentsRequest $request, int $studyProgram, int $period, int $stage): JsonResponse
    {
        $this->scope->period($studyProgram, $period);
        $ref = $this->scope->stage($period, $stage);

        try {
            $tree = $this->components->replace($studyProgram, $period, $ref, $request->input('components'));
        } catch (WeightTotalException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
                'mismatches' => $e->mismatches,
            ], 422);
        }

        return response()->json(['data' => $this->payload($ref, $tree, $request->user(), $studyProgram)]);
    }

    /**
     * @param  list<array<string, mixed>>  $tree
     * @return array<string, mixed>
     */
    private function payload(StageRef $stage, array $tree, User $user, int $studyProgram): array
    {
        $samePhase = array_values(array_filter(
            $this->scope->stages($stage->periodId),
            fn (StageRef $s) => $s->phase === $stage->phase,
        ));

        return [
            'stage' => ['id' => $stage->id, 'name' => $stage->name, 'order' => $stage->order, 'phase' => $stage->phase],
            'phase' => $stage->phase,
            // Komponen diikat per fase: tahap-tahap ini memakai pohon yang sama.
            'phase_stages' => array_map(fn (StageRef $s) => ['id' => $s->id, 'name' => $s->name], $samePhase),
            'components' => $tree,
            'total_weight' => AssessmentComponentService::total($tree),
            'roles' => AssessmentComponentService::ROLES,
            'can_edit' => $this->scope->canEdit($user, $studyProgram),
        ];
    }
}
