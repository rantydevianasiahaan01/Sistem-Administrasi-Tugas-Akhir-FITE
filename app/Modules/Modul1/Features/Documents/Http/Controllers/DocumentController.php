<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;
use App\Modules\Modul1\Features\Documents\Services\DocumentPresenter;
use App\Modules\Modul1\Features\Documents\Services\DocumentsGate;
use App\Modules\Modul1\Features\Documents\Services\DocumentSubmissionService;
use App\Modules\Modul1\Features\Documents\Services\SimilarityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Documents (FR-M05-01, -03, -04; Route API v3 §9). {group} → GroupSummary (binding Grouping §2.5).
 * Aturan di DocumentSubmissionService dan SimilarityService; hak akses lewat DocumentsGate.
 */
final class DocumentController
{
    public function __construct(
        private readonly DocumentSubmissionService $documents,
        private readonly SimilarityService $similarity,
        private readonly DocumentPresenter $presenter,
        private readonly DocumentsGate $access,
    ) {}

    /** GET /groups/{group}/stages/{stage}/documents (AC1–AC2): checklist + status + jendela. */
    public function index(Request $request, GroupSummary $group, int $stage): JsonResponse
    {
        $user = $request->user();
        $this->access->authorize($this->access->canView($group->id, $user->id), 'melihat dokumen kelompok ini');
        $items = $this->documents->checklist($group, $stage);

        return response()->json([
            'data' => array_map(fn ($i) => $this->presenter->submission($i['submission'], $user, $i['required']), $items),
            'window' => $this->documents->window($group->id, $stage),
            'can_upload' => $this->access->isMember($group->id, $user->id) && $group->supervisorsPublished,
        ]);
    }

    /** POST /groups/{group}/stages/{stage}/documents: multipart `required_document_id`, `file`. */
    public function store(Request $request, GroupSummary $group, int $stage): JsonResponse
    {
        $request->validate(['required_document_id' => ['required', 'integer'], 'file' => ['required', 'file']]);
        $row = $this->documents->upload($group, $stage, $request->integer('required_document_id'), $request->file('file'), $request->user());

        return response()->json(['data' => $this->presenter->submission($row, $request->user())], 201);
    }

    /** GET /document-submissions/{documentSubmission}: metadata + review + file_id. */
    public function show(Request $request, DocumentSubmission $documentSubmission): JsonResponse
    {
        $user = $request->user();
        $this->access->authorize($this->access->canView($documentSubmission->ta_group_id, $user->id), 'melihat dokumen ini');

        return response()->json(['data' => $this->presenter->submission($documentSubmission, $user, null, true)]);
    }

    /** GET /document-submissions/{documentSubmission}/reviews: anggota, pembimbing, Koordinator. */
    public function reviews(Request $request, DocumentSubmission $documentSubmission): JsonResponse
    {
        $this->access->authorize($this->access->canFollow($documentSubmission->ta_group_id, $request->user()->id), 'melihat riwayat review dokumen ini');

        return response()->json(['data' => $this->documents->reviews($documentSubmission)->map(fn ($r) => $this->presenter->review($r))->values()]);
    }

    /** POST /document-submissions/{documentSubmission}/reviews (M05-03 AC1–AC4): `decision`, `comment`. */
    public function review(Request $request, DocumentSubmission $documentSubmission): JsonResponse
    {
        $review = $this->documents->review($documentSubmission, $request->user(), (string) $request->input('decision'), $request->input('comment'));

        return response()->json(['data' => $this->presenter->review($review->load('reviewer:id,name'))], 201);
    }

    /** GET /groups/{group}/similarity-checks: anggota, pembimbing (lihat), Koordinator. */
    public function similarity(Request $request, GroupSummary $group): JsonResponse
    {
        $user = $request->user();
        $this->access->authorize($this->access->canFollow($group->id, $user->id), 'melihat hasil similarity kelompok ini');

        return response()->json(['data' => $this->similarity->forGroup($group->id)->map(fn ($c) => $this->presenter->similarity($c, $user))->values()]);
    }

    /** POST /groups/{group}/similarity-checks (M05-04 AC2–AC3). */
    public function storeSimilarity(Request $request, GroupSummary $group): JsonResponse
    {
        $check = $this->similarity->submit(
            $group, $request->user(),
            $request->only(['document_submission_id', 'turnitin_percent', 'genai_percent']),
            $request->file('turnitin_proof'), $request->file('genai_proof'),
        );

        return response()->json(['data' => $this->presenter->similarity($check, $request->user())], 201);
    }

    /** POST /similarity-checks/{similarityCheck}/validate (M05-04 AC1, AC4): `result`, `note`. */
    public function validateSimilarity(Request $request, SimilarityCheck $similarityCheck): JsonResponse
    {
        $check = $this->similarity->validate($similarityCheck, $request->user(), (string) $request->input('result'), $request->input('note'));

        return response()->json(['data' => $this->presenter->similarity($check, $request->user())]);
    }
}
