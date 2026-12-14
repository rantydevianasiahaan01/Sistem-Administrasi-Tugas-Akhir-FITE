<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Http\Controllers;

use App\Modules\Modul1\Features\MasterData\Http\Requests\PeriodRequest;
use App\Modules\Modul1\Features\MasterData\Http\Resources\AcademicPeriodResource;
use App\Modules\Modul1\Features\MasterData\Models\AcademicPeriod;
use App\Modules\Modul1\Features\MasterData\Services\AcademicPeriodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** /academic-periods (FR-M00-04; Route API §4.3). */
final class AcademicPeriodController
{
    public function __construct(private readonly AcademicPeriodService $periods) {}

    /** Koordinator dibatasi prodinya; BAAF boleh memfilter study_program_id. Filter status. */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', AcademicPeriod::class);
        $user = $request->user();

        $query = AcademicPeriod::query()->with('studyProgram')
            ->orderByDesc('start_date')->orderBy('id');

        if (! $user->isBaaf()) {
            $query->where('study_program_id', $user->study_program_id);
        } elseif ($request->filled('filter.study_program_id')) {
            $query->where('study_program_id', $request->integer('filter.study_program_id'));
        }
        if ($status = $request->string('filter.status')->toString()) {
            $query->where('status', $status);
        }

        $perPage = min(100, max(1, $request->integer('per_page', 15)));

        return AcademicPeriodResource::collection($query->paginate($perPage));
    }

    public function show(AcademicPeriod $period): AcademicPeriodResource
    {
        Gate::authorize('view', $period);

        return new AcademicPeriodResource($period->load('studyProgram'));
    }

    public function store(PeriodRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['study_program_id'] = (int) ($data['study_program_id'] ?? $request->user()->study_program_id);
        Gate::authorize('create', [AcademicPeriod::class, $data['study_program_id']]);

        $period = $this->periods->create($data);

        return (new AcademicPeriodResource($period->load('studyProgram')))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(PeriodRequest $request, AcademicPeriod $period): AcademicPeriodResource
    {
        Gate::authorize('update', $period);

        return new AcademicPeriodResource($this->periods->update($period, $request->validated())->load('studyProgram'));
    }

    public function activate(AcademicPeriod $period): AcademicPeriodResource
    {
        Gate::authorize('update', $period);

        return new AcademicPeriodResource($this->periods->activate($period)->load('studyProgram'));
    }

    public function deactivate(AcademicPeriod $period): AcademicPeriodResource
    {
        Gate::authorize('update', $period);

        return new AcademicPeriodResource($this->periods->deactivate($period)->load('studyProgram'));
    }

    public function destroy(AcademicPeriod $period): Response
    {
        Gate::authorize('delete', $period);
        $this->periods->delete($period);

        return response()->noContent();
    }
}
