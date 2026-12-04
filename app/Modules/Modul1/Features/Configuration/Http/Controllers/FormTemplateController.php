<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Controllers;

use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Configuration\Models\FormTemplate;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\FormTemplateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Template form resmi (FR-M04-10). Kelola: `CP/form-templates` (Route API §5, Koordinator prodi).
 * Pakai: `/form-templates` + `download-url` (Route API §8.3, MHS/DSN/KOOR prodinya; BAAF memilih prodi).
 */
final class FormTemplateController
{
    public function __construct(
        private readonly ConfigurationScope $scope,
        private readonly FormTemplateService $templates,
        private readonly FileAccessService $files,
        private readonly PeriodReader $periods,
    ) {}

    /** GET CP/form-templates: aktif per jenis + riwayat versi (KOOR prodi, BAAF lihat). */
    public function indexConfig(Request $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->authorizeView($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);
        $user = $request->user();

        return response()->json([
            'data' => $this->templates->catalog($studyProgram, $period, $user),
            'history' => $this->templates->history($studyProgram, $period)->map(fn (FormTemplate $t) => $this->templates->present($t, $user))->values(),
        ]);
    }

    /** POST CP/form-templates (AC2–AC3): multipart `type` + `file` (DOC/DOCX ≤ 5 MB). */
    public function store(Request $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->authorizeEdit($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);
        $request->validate(['type' => ['required', 'string'], 'file' => ['required', 'file']]);

        $t = $this->templates->upload($studyProgram, $period, (string) $request->input('type'), $request->file('file'), $request->user());

        return response()->json(['data' => $this->templates->present($t, $request->user())], 201);
    }

    /**
     * GET /form-templates (AC1, AC4): template aktif per jenis untuk prodi dan periode aktif pengguna;
     * `available: false` bila belum ada. BAAF wajib `study_program_id`; `period_id` opsional.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $programId = $user->isBaaf() ? ($request->integer('study_program_id') ?: null) : $user->study_program_id;
        abort_if($programId === null, 422, 'Pilih prodi (study_program_id).');
        if ($request->filled('period_id')) {
            $this->scope->authorizeRead($user, (int) $programId);
            $period = $this->scope->period((int) $programId, $request->integer('period_id'));
        } else {
            $period = $this->periods->activePeriod((int) $programId);
        }

        return response()->json([
            'data' => $period !== null ? $this->templates->catalog((int) $programId, $period->id, $user) : [],
            'meta' => ['study_program_id' => (int) $programId, 'period_id' => $period?->id],
        ]);
    }

    /** POST /form-templates/{formTemplate}/download-url: signed URL berkas DOC/DOCX asli (5 menit). */
    public function downloadUrl(Request $request, int $formTemplate): JsonResponse
    {
        $t = FormTemplate::query()->findOrFail($formTemplate);
        abort_unless($this->templates->canDownload($request->user(), $t), 403, 'Anda tidak berhak mengunduh template ini.');
        $signed = $this->files->downloadUrl($t->file_id, (int) $request->user()->id);

        return response()->json(['data' => ['url' => $signed->url, 'expires_at' => $signed->expiresAt->format(DATE_ATOM)]]);
    }
}
