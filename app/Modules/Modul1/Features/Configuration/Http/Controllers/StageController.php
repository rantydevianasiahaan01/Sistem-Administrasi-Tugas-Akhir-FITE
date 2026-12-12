<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Controllers;

use App\Modules\Modul1\Features\Configuration\Http\Requests\ApprovalStepsRequest;
use App\Modules\Modul1\Features\Configuration\Http\Requests\ReorderStagesRequest;
use App\Modules\Modul1\Features\Configuration\Http\Requests\StageStatusRequest;
use App\Modules\Modul1\Features\Configuration\Http\Requests\StoreStageRequest;
use App\Modules\Modul1\Features\Configuration\Http\Requests\UpdateStageRequest;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Modules\Modul1\Features\Configuration\Models\StageApprovalStep;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\StageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/** CP/stages — template tahapan dan rantai approval (FR-M01-02; T4-34). */
final class StageController extends Controller
{
    public function __construct(
        private readonly ConfigurationScope $scope,
        private readonly StageService $stages,
    ) {}

    public function index(Request $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);

        return response()->json(['data' => $this->stages->list($studyProgram, $period)->map(fn (Stage $s) => $this->present($s))->values()]);
    }

    public function store(StoreStageRequest $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->period($studyProgram, $period);
        $stage = $this->stages->create($studyProgram, $period, $request->validated());

        return response()->json(['data' => $this->present($stage)], 201);
    }

    public function update(UpdateStageRequest $request, int $studyProgram, int $period, int $stage): JsonResponse
    {
        return response()->json(['data' => $this->present(
            $this->stages->update($this->find($studyProgram, $period, $stage), $request->validated())
        )]);
    }

    public function status(StageStatusRequest $request, int $studyProgram, int $period, int $stage): JsonResponse
    {
        return response()->json(['data' => $this->present(
            $this->stages->setActive($this->find($studyProgram, $period, $stage), $request->boolean('is_active'))
        )]);
    }

    public function destroy(Request $request, int $studyProgram, int $period, int $stage): Response
    {
        $this->scope->authorizeEdit($request->user(), $studyProgram);
        $this->stages->delete($this->find($studyProgram, $period, $stage));

        return response()->noContent();
    }

    public function reorder(ReorderStagesRequest $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->period($studyProgram, $period);
        $this->stages->reorder($studyProgram, $period, $request->validated('stage_ids'));

        return response()->json(['data' => $this->stages->list($studyProgram, $period)->map(fn (Stage $s) => $this->present($s))->values()]);
    }

    public function approvalSteps(ApprovalStepsRequest $request, int $studyProgram, int $period, int $stage): JsonResponse
    {
        return response()->json(['data' => $this->present(
            $this->stages->setApprovalSteps($this->find($studyProgram, $period, $stage), $request->validated('steps'))
        )]);
    }

    /** Tahap harus milik prodi-periode di URL; bila tidak → 404 (scoped binding manual). */
    private function find(int $studyProgram, int $period, int $stage): Stage
    {
        $this->scope->period($studyProgram, $period);

        return Stage::query()
            ->whereKey($stage)
            ->where('study_program_id', $studyProgram)
            ->where('academic_period_id', $period)
            ->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function present(Stage $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'order' => $s->order,
            'phase' => $s->phase,
            'mode' => $s->mode,
            'is_active' => $s->is_active,
            'approval_steps' => $s->mode === 'approval_chain'
                ? $s->approvalSteps->map(fn (StageApprovalStep $a) => ['order' => $a->step_order, 'approver_role' => $a->approver_role])->values()
                : [],
        ];
    }
}
