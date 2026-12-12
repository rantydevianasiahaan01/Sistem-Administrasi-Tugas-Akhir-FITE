<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Http\Controllers;

use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use App\Modules\Modul1\Features\Registration\Services\EligibilityRequirementService;
use App\Modules\Modul1\Features\Registration\Services\RegistrationPresenter;
use App\Modules\Modul1\Features\Registration\Services\RegistrationScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `CP/eligibility-requirements` (FR-M01-05; Route API v3 §5). Lihat: KOOR prodi, BAAF, MHS/DSN
 * prodinya. Ubah: Koordinator prodi (lainnya 403). Syarat di luar prodi-periode URL = 404.
 */
final class EligibilityRequirementController
{
    public function __construct(
        private readonly RegistrationScope $scope,
        private readonly EligibilityRequirementService $requirements,
    ) {}

    public function index(Request $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->authorizeConfigRead($request->user(), $studyProgram);
        $this->scope->configPeriod($studyProgram, $period);
        $activeOnly = ! ($request->user()->isCoordinatorOf($studyProgram) || $request->user()->isBaaf());

        return response()->json(['data' => $this->requirements->list($studyProgram, $period, $activeOnly)
            ->map(fn (EligibilityRequirement $r) => RegistrationPresenter::requirement($r))->values()]);
    }

    public function store(Request $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->authorizeConfigEdit($request->user(), $studyProgram);
        $this->scope->configPeriod($studyProgram, $period);

        return response()->json(['data' => RegistrationPresenter::requirement(
            $this->requirements->create($studyProgram, $period, $request->all())
        )], 201);
    }

    public function update(Request $request, int $studyProgram, int $period, int $eligibilityRequirement): JsonResponse
    {
        $this->scope->authorizeConfigEdit($request->user(), $studyProgram);

        return response()->json(['data' => RegistrationPresenter::requirement(
            $this->requirements->update($this->find($studyProgram, $period, $eligibilityRequirement), $request->all())
        )]);
    }

    /** AC2: body `is_active`. */
    public function status(Request $request, int $studyProgram, int $period, int $eligibilityRequirement): JsonResponse
    {
        $this->scope->authorizeConfigEdit($request->user(), $studyProgram);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        return response()->json(['data' => RegistrationPresenter::requirement(
            $this->requirements->setActive($this->find($studyProgram, $period, $eligibilityRequirement), (bool) $data['is_active'])
        )]);
    }

    public function destroy(Request $request, int $studyProgram, int $period, int $eligibilityRequirement): Response
    {
        $this->scope->authorizeConfigEdit($request->user(), $studyProgram);
        $this->requirements->delete($this->find($studyProgram, $period, $eligibilityRequirement));

        return response()->noContent();
    }

    private function find(int $studyProgram, int $period, int $id): EligibilityRequirement
    {
        $this->scope->configPeriod($studyProgram, $period);

        return EligibilityRequirement::query()->whereKey($id)
            ->where('study_program_id', $studyProgram)->where('academic_period_id', $period)->firstOrFail();
    }
}
