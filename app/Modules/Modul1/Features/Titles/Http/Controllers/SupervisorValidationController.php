<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Http\Controllers;

use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use App\Modules\Modul1\Features\Titles\Http\Resources\TitleProposalResource;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Services\TitleProposalService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Validasi pembimbing oleh Koordinator (FR-M03-04; Route API v3 §7.3, bagian Titles). */
final class SupervisorValidationController
{
    public function __construct(private readonly TitleProposalService $proposals) {}

    /** GET /supervisor-validations — antrean usulan `selected` di prodi Koordinator. */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewValidations', TitleProposal::class);

        $items = $this->proposals->inProgram((int) $request->user()->study_program_id, ProposalStatus::Selected);

        return TitleProposalResource::collection($items->load(['submitter', 'selector']));
    }

    /** POST /title-proposals/{titleProposal}/approve-supervisor (AC1, AC3). */
    public function approve(Request $request, TitleProposal $titleProposal): TitleProposalResource
    {
        Gate::authorize('validate', $titleProposal);
        $data = $request->validate([
            'secondary_supervisor_id' => ['nullable', 'integer'],
            'quota_override_reason' => ['nullable', 'string', 'max:1000'],
        ], [], ['secondary_supervisor_id' => 'Pembimbing 2']);

        $proposal = $this->proposals->approveSupervisor(
            $titleProposal, $request->user(),
            isset($data['secondary_supervisor_id']) ? (int) $data['secondary_supervisor_id'] : null,
            $data['quota_override_reason'] ?? null,
        );

        return new TitleProposalResource($proposal->load(['submitter', 'selector', 'validator']));
    }

    /** POST /title-proposals/{titleProposal}/reject-supervisor (AC2, catatan wajib). */
    public function reject(Request $request, TitleProposal $titleProposal): TitleProposalResource
    {
        Gate::authorize('validate', $titleProposal);
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:1000']], [], ['note' => 'catatan']);

        return new TitleProposalResource($this->proposals->rejectSupervisor($titleProposal, $request->user(), $data['note'])->load('submitter'));
    }
}
