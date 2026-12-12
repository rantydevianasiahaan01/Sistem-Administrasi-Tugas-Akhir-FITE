<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Timeline\Http\Controllers;

use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Timeline\Http\Requests\ActivityRequest;
use App\Modules\Modul1\Features\Timeline\Http\Requests\ImportTimelineRequest;
use App\Modules\Modul1\Features\Timeline\Models\TimelineActivity;
use App\Modules\Modul1\Features\Timeline\Services\TimelineScope;
use App\Modules\Modul1\Features\Timeline\Services\TimelineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** Timeline periode (FR-M01-03; T4-35). */
final class TimelineController extends Controller
{
    public function __construct(
        private readonly TimelineScope $scope,
        private readonly TimelineService $timeline,
        private readonly PeriodReader $periods,
    ) {}

    /** GET CP/timeline — Koordinator, BAAF, MHS/DSN prodinya. `can_edit` untuk tombol ubah (AC4). */
    public function show(Request $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $p = $this->scope->period($studyProgram, $period);

        return response()->json(['data' => $this->payload($p) + [
            'can_edit' => $this->scope->canEdit($request->user(), $studyProgram),
        ]]);
    }

    public function store(ActivityRequest $request, int $studyProgram, int $period): JsonResponse
    {
        $p = $this->scope->period($studyProgram, $period);

        return response()->json(['data' => $this->timeline->present($this->timeline->create($p, $request->validated()))], 201);
    }

    public function update(ActivityRequest $request, int $studyProgram, int $period, int $activity): JsonResponse
    {
        $p = $this->scope->period($studyProgram, $period);

        return response()->json(['data' => $this->timeline->present(
            $this->timeline->update($p, $this->find($period, $activity), $request->validated())
        )]);
    }

    public function destroy(Request $request, int $studyProgram, int $period, int $activity): Response
    {
        $this->scope->authorizeEdit($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);
        $this->timeline->delete($this->find($period, $activity));

        return response()->noContent();
    }

    public function import(ImportTimelineRequest $request, int $studyProgram, int $period): JsonResponse
    {
        $p = $this->scope->period($studyProgram, $period);
        $result = $this->timeline->import($p, $request->file('file'), $request->input('mode', 'append'));

        return response()->json(['data' => $result + ['timeline' => $this->payload($p)]]);
    }

    /** GET /config/timeline-import-template — Koordinator. */
    public function template(Request $request): BinaryFileResponse
    {
        if (! $request->user()->isCoordinator()) {
            throw new AccessDeniedHttpException('Template impor timeline hanya untuk Koordinator TA.');
        }

        return response()->download($this->timeline->templatePath(), 'template-impor-timeline.xlsx')->deleteFileAfterSend();
    }

    /** GET /timelines — BAAF: timeline semua prodi pada periode aktif, baca saja (AC4). */
    public function all(Request $request): JsonResponse
    {
        if (! $request->user()->isBaaf()) {
            throw new AccessDeniedHttpException('Daftar timeline semua prodi hanya untuk BAAF.');
        }

        $data = [];
        foreach ($this->periods->studyPrograms() as $program) {
            $active = $this->periods->activePeriod($program->id);
            $data[] = [
                'study_program_id' => $program->id,
                'study_program_code' => $program->code,
                'study_program_name' => $program->name,
                'period' => $active === null ? null : $this->payload($active),
            ];
        }

        return response()->json(['data' => $data, 'meta' => ['can_edit' => false]]);
    }

    /** GET /timeline — timeline periode aktif prodi pengguna (Beranda, FR-M00-14). */
    public function mine(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->study_program_id === null) {
            return $this->all($request);
        }
        $this->scope->authorizeView($user, $user->study_program_id);
        $active = $this->periods->activePeriod($user->study_program_id);

        return response()->json(['data' => $active === null ? null : $this->payload($active) + [
            'can_edit' => $this->scope->canEdit($user, $user->study_program_id),
        ]]);
    }

    /** @return array<string, mixed> */
    private function payload(PeriodData $p): array
    {
        return [
            'period_id' => $p->id,
            'study_program_id' => $p->studyProgramId,
            'period_name' => $p->name,
            'start_date' => $p->startDate->format('Y-m-d'),
        ] + $this->timeline->view($p);
    }

    private function find(int $period, int $activity): TimelineActivity
    {
        $a = TimelineActivity::query()->where('academic_period_id', $period)->find($activity);
        if ($a === null) {
            throw new NotFoundHttpException('Kegiatan tidak ditemukan di timeline periode ini.');
        }

        return $a;
    }
}
