<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Features\Titles\Data\ProposalStatus;
use App\Modules\Modul1\Features\Titles\Http\Requests\TitleProposalRequest;
use App\Modules\Modul1\Features\Titles\Http\Resources\TitleProposalResource;
use App\Modules\Modul1\Features\Titles\Models\TitleProposal;
use App\Modules\Modul1\Features\Titles\Services\TitleProposalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Usulan judul (FR-M03-03; Route API v3 §7.2). {group} dibinding ke GroupSummary. */
final class TitleProposalController
{
    public function __construct(private readonly TitleProposalService $proposals) {}

    /** GET /groups/{group}/title-proposals — usulan aktif + riwayat. */
    public function groupIndex(GroupSummary $group): AnonymousResourceCollection
    {
        Gate::authorize('viewForGroup', [TitleProposal::class, $group]);

        return TitleProposalResource::collection($this->proposals->forGroup($group->id));
    }

    /** POST /groups/{group}/title-proposals (AC1–AC2). */
    public function store(TitleProposalRequest $request, GroupSummary $group): JsonResponse
    {
        Gate::authorize('create', [TitleProposal::class, $group]);

        $proposal = $this->proposals->submit($group, $request->user(), $request->validated());

        return (new TitleProposalResource($proposal->load('submitter')))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /** GET /title-proposals — dosen: usulan menunggu dosen di prodinya (AC5: hanya judul/deskripsi). */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', TitleProposal::class);

        return TitleProposalResource::collection(
            $this->proposals->inProgram((int) $request->user()->study_program_id, ProposalStatus::PendingLecturer),
        );
    }

    public function show(TitleProposal $titleProposal): TitleProposalResource
    {
        Gate::authorize('view', $titleProposal);

        return new TitleProposalResource($titleProposal->load(['submitter', 'selector', 'validator']));
    }

    /** POST /title-proposals/{titleProposal}/claim (AC3, FOR UPDATE). */
    public function claim(Request $request, TitleProposal $titleProposal): TitleProposalResource
    {
        Gate::authorize('claim', $titleProposal);

        return new TitleProposalResource($this->proposals->claim($titleProposal, $request->user()));
    }

    /** POST /title-proposals/{titleProposal}/decline (AC4, alasan wajib). */
    public function decline(Request $request, TitleProposal $titleProposal): TitleProposalResource
    {
        Gate::authorize('claim', $titleProposal);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']], [], ['reason' => 'alasan']);

        return new TitleProposalResource($this->proposals->decline($titleProposal, $request->user(), $data['reason']));
    }
}
