<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Http\Controllers;

use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use App\Modules\Modul1\Features\Registration\Models\RegistrationRequirementItem;
use App\Modules\Modul1\Features\Registration\Models\TaRegistration;
use App\Modules\Modul1\Features\Registration\Services\RegistrationPresenter;
use App\Modules\Modul1\Features\Registration\Services\RegistrationScope;
use App\Modules\Modul1\Features\Registration\Services\RegistrationWindow;
use App\Modules\Modul1\Features\Registration\Services\StudentRegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Pendaftaran oleh mahasiswa (FR-M02-01, -02, -04; Route API v3 §6). Pemilik saja; aturan status,
 * jendela, dan kelengkapan di StudentRegistrationService.
 */
final class StudentRegistrationController
{
    public function __construct(
        private readonly StudentRegistrationService $service,
        private readonly RegistrationPresenter $presenter,
        private readonly RegistrationScope $scope,
        private readonly RegistrationWindow $window,
    ) {}

    /**
     * GET /me/registration: pendaftaran periode aktif + checklist + status; `data: null` bila belum ada.
     * `meta` memuat periode aktif, syarat aktif, dan jendela pendaftaran.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        Gate::authorize('create', TaRegistration::class);
        $period = $this->scope->activePeriodOf($user);
        $r = $this->service->current($user);

        return response()->json([
            'data' => $r !== null ? $this->presenter->present($r, $user) : null,
            'meta' => [
                'period' => $period !== null ? ['id' => $period->id, 'name' => $period->name] : null,
                'requirements' => $period === null ? [] : EligibilityRequirement::query()
                    ->where('study_program_id', $user->study_program_id)->where('academic_period_id', $period->id)
                    ->where('is_active', true)->orderBy('id')->get()
                    ->map(fn (EligibilityRequirement $q) => RegistrationPresenter::requirement($q))->values(),
                'window' => $period !== null ? $this->window->state($period->id) : null,
            ],
        ]);
    }

    /** POST /registrations: membuat draf (AC1–AC3). 409 bila jendela tutup atau sudah ada. */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', TaRegistration::class);

        return response()->json(['data' => $this->presenter->present($this->service->create($request->user()), $request->user())], 201);
    }

    /** PUT /registrations/{registration}: simpan draf (`items[]`). */
    public function update(Request $request, TaRegistration $registration): JsonResponse
    {
        Gate::authorize('update', $registration);
        $r = $this->service->saveItems($registration, $request->user(), (array) $request->input('items', []));

        return response()->json(['data' => $this->presenter->present($r, $request->user())]);
    }

    /** POST /registrations/{registration}/evidences: multipart `eligibility_requirement_id`, `value`, `selected_alternative?`, `file`. */
    public function storeEvidence(Request $request, TaRegistration $registration): JsonResponse
    {
        Gate::authorize('update', $registration);
        $request->validate([
            'eligibility_requirement_id' => ['required', 'integer'],
            'value' => ['nullable', 'string', 'max:50'],
            'selected_alternative' => ['nullable', 'string', 'max:50'],
            'file' => ['required', 'file'],
        ]);
        $item = $this->service->attachEvidence(
            $registration, $request->user(), $request->integer('eligibility_requirement_id'), $request->file('file'),
            $request->input('value'), $request->input('selected_alternative'),
        );

        return response()->json(['data' => $this->presenter->item($item, $request->user())], 201);
    }

    /** DELETE /registrations/{registration}/evidences/{evidence}: {evidence} = id item. */
    public function destroyEvidence(Request $request, TaRegistration $registration, int $evidence): Response
    {
        Gate::authorize('update', $registration);
        $item = RegistrationRequirementItem::query()->where('ta_registration_id', $registration->id)->findOrFail($evidence);
        $this->service->removeEvidence($registration, $request->user(), $item);

        return response()->noContent();
    }

    /** POST /registrations/{registration}/submit. */
    public function submit(Request $request, TaRegistration $registration): JsonResponse
    {
        Gate::authorize('submit', $registration);

        return response()->json(['data' => $this->presenter->present($this->service->submit($registration, $request->user()), $request->user())]);
    }

    /** POST /registrations/{registration}/resubmit. */
    public function resubmit(Request $request, TaRegistration $registration): JsonResponse
    {
        Gate::authorize('submit', $registration);

        return response()->json(['data' => $this->presenter->present($this->service->resubmit($registration, $request->user()), $request->user())]);
    }
}
