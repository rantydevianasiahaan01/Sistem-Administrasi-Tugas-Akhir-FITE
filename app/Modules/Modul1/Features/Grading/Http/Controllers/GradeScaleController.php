<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grading\Http\Controllers;

use App\Models\User;
use App\Modules\Modul1\Features\Grading\Http\Requests\UpdateGradeScaleRequest;
use App\Modules\Modul1\Features\Grading\Services\GradeScaleException;
use App\Modules\Modul1\Features\Grading\Services\GradeScaleService;
use App\Modules\Modul1\Features\Grading\Services\GradingScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Skala nilai dan klasifikasi hasil (FR-M01-07; Route API v3 §5 `CP/grade-scale`). */
final class GradeScaleController extends Controller
{
    public function __construct(
        private readonly GradingScope $scope,
        private readonly GradeScaleService $scales,
    ) {}

    /** GET CP/grade-scale — Koordinator prodi, BAAF. */
    public function show(Request $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);

        return response()->json(['data' => $this->payload($this->scales->current($studyProgram, $period), $request->user(), $studyProgram)]);
    }

    /** PUT CP/grade-scale — Koordinator prodi. Tumpang tindih/celah 0–100 = 422 + `issues`. */
    public function update(UpdateGradeScaleRequest $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->period($studyProgram, $period);

        try {
            $data = $this->scales->replace($studyProgram, $period, $request->input('bands'), $request->input('classifications'));
        } catch (GradeScaleException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
                'issues' => $e->issues,
            ], 422);
        }

        return response()->json(['data' => $this->payload($data, $request->user(), $studyProgram)]);
    }

    /**
     * @param  array{bands: list<array<string, mixed>>, classifications: list<array<string, mixed>>}  $data
     * @return array<string, mixed>
     */
    private function payload(array $data, User $user, int $studyProgram): array
    {
        $flagged = fn (string $flag) => collect($data['bands'])->firstWhere($flag, true)['letter'] ?? null;

        return $data + [
            'min_pass_letter' => $flagged('is_min_pass'),
            'extra_window_max_letter' => $flagged('is_max_extra_window'),
            'can_edit' => $this->scope->canEdit($user, $studyProgram),
        ];
    }
}
