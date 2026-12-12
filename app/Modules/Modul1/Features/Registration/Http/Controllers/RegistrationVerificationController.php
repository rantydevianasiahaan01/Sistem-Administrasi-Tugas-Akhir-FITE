<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Http\Controllers;

use App\Modules\Modul1\Features\Registration\Http\Requests\VerifyRegistrationRequest;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationPresenter;
use App\Modules\Modul1\Features\Registration\Services\RegistrationScope;
use App\Modules\Modul1\Features\Registration\Services\RegistrationVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

/** Antrean dan keputusan verifikasi kelayakan (FR-M02-03; T4-37). */
final class RegistrationVerificationController extends Controller
{
    public function __construct(
        private readonly RegistrationVerificationService $service,
        private readonly RegistrationScope $scope,
        private readonly RegistrationPresenter $presenter,
    ) {}

    /** GET /registrations — KOOR (prodinya), BAAF (semua). Filter status (bawaan pending), period_id, study_program_id, search. */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', TaRegistration::class);
        $filters = $request->validate([
            'status' => ['sometimes', 'in:'.implode(',', TaRegistration::STATUSES)],
            'period_id' => ['sometimes', 'integer'],
            'study_program_id' => ['sometimes', 'integer'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $this->service->queue($request->user(), $filters);

        return response()->json([
            'data' => collect($page->items())->map(fn (TaRegistration $r) => [
                'id' => $r->id,
                'status' => $r->status,
                'academic_period_id' => $r->academic_period_id,
                'submitted_at' => $r->submitted_at?->toIso8601String(),
                'student' => $r->student?->only(['id', 'username', 'name', 'class']),
                'items_count' => $r->items_count,
                'flagged_items_count' => $r->flagged_items_count,
            ]),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(), 'total' => $page->total(),
                'can_verify' => $request->user()->isCoordinator(),
            ],
        ]);
    }

    /** GET /registrations/{registration} — item + bukti + nilai minimum. */
    public function show(Request $request, TaRegistration $registration): JsonResponse
    {
        Gate::authorize('view', $registration);

        return response()->json(['data' => $this->present($this->service->load($registration), $request)]);
    }

    /** POST /registrations/{registration}/verify — KOOR prodi; BAAF → 403 (AC4). */
    public function verify(VerifyRegistrationRequest $request, TaRegistration $registration): JsonResponse
    {
        $r = $this->service->verify(
            $registration, $request->user(), $request->input('decision'),
            $request->validated('items'), $request->input('reason'),
        );

        return response()->json(['data' => $this->present($r, $request)]);
    }

    /** GET /registrations/{registration}/history (FR-M02-04 AC2): pengajuan dan keputusan beserta alasan. */
    public function history(Request $request, TaRegistration $registration): JsonResponse
    {
        Gate::authorize('view', $registration);

        return response()->json(['data' => $registration->decision_history ?? []]);
    }

    /** @return array<string, mixed> */
    private function present(TaRegistration $r, Request $request): array
    {
        return $this->presenter->present($r, $request->user());
    }
}
