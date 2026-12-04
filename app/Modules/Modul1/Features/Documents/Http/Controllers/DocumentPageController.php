<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Http\Controllers;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Services\DocumentsGate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Halaman web M05 (Route API v3 §9): dokumen kelompok, detail pengumpulan, similarity. */
final class DocumentPageController
{
    public function __construct(private readonly DocumentsGate $access) {}

    /** /kelompok/{group}/dokumen: anggota, pembimbing, Koordinator, penguji (lihat), BAAF. */
    public function index(Request $request, GroupSummary $group): View
    {
        abort_unless($this->access->canView($group->id, $request->user()->id), 403);

        return view('modul1-documents::pages.index', ['group' => $group]);
    }

    /** /kelompok/{group}/dokumen/{documentSubmission}. */
    public function show(Request $request, GroupSummary $group, int $documentSubmission): View
    {
        abort_unless($this->access->canView($group->id, $request->user()->id), 403);
        $submission = DocumentSubmission::query()->whereKey($documentSubmission)->where('ta_group_id', $group->id)->firstOrFail();

        return view('modul1-documents::pages.show', ['group' => $group, 'submission' => $submission]);
    }

    /** /kelompok/{group}/similarity: anggota, pembimbing (lihat), Koordinator. */
    public function similarity(Request $request, GroupSummary $group): View
    {
        abort_unless($this->access->canFollow($group->id, $request->user()->id), 403);

        return view('modul1-documents::pages.similarity', ['group' => $group]);
    }
}
