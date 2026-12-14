<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Controllers;

use App\Modules\Modul1\Features\Configuration\Http\Requests\UpdateProfileRequest;
use App\Modules\Modul1\Features\Configuration\Models\ProgramConfiguration;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** GET/PUT C/profile — profil konfigurasi prodi (FR-M01-01; T4-34). */
final class ProfileController extends Controller
{
    public function __construct(
        private readonly ConfigurationScope $scope,
        private readonly ProfileService $profiles,
    ) {}

    public function show(Request $request, int $studyProgram): JsonResponse
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $period = $this->scope->period($studyProgram, $request->filled('period_id') ? $request->integer('period_id') : null);
        $config = $this->profiles->find($studyProgram, $period->id);

        return response()->json(['data' => $config ? $this->present($config) : null, 'period_id' => $period->id]);
    }

    public function update(UpdateProfileRequest $request, int $studyProgram): JsonResponse
    {
        $period = $this->scope->period($studyProgram, $request->filled('period_id') ? $request->integer('period_id') : null);
        $config = $this->profiles->save($studyProgram, $period->id, $request->validated('parameters'));

        return response()->json(['data' => $this->present($config)]);
    }

    /** @return array<string, mixed> */
    private function present(ProgramConfiguration $c): array
    {
        return [
            'study_program_id' => $c->study_program_id,
            'period_id' => $c->academic_period_id,
            'version' => $c->version,
            'parameters' => $c->parameters,
            'updated_at' => $c->updated_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
