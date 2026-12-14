<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Controllers;

use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use App\Modules\Modul1\Features\Configuration\Services\RequiredDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Dokumen wajib per tahap (FR-M01-04; Route API v3 §5). Lihat: Koordinator prodi, BAAF, MHS/DSN
 * prodinya. Ubah: Koordinator prodi saja (prodi lain 403). Tahap/dokumen di luar prodi-periode URL = 404.
 */
final class RequiredDocumentController
{
    public function __construct(
        private readonly ConfigurationScope $scope,
        private readonly RequiredDocumentService $documents,
    ) {}

    /** GET CP/required-documents — semua dokumen wajib periode (untuk halaman konfigurasi). */
    public function indexPeriod(Request $request, int $studyProgram, int $period): JsonResponse
    {
        $this->scope->authorizeRead($request->user(), $studyProgram);
        $this->scope->period($studyProgram, $period);

        return response()->json(['data' => $this->documents->forPeriod($studyProgram, $period)->map(fn ($d) => self::present($d))->values()]);
    }

    /** GET CP/stages/{stage}/required-documents — checklist dokumen tahap. */
    public function index(Request $request, int $studyProgram, int $period, int $stage): JsonResponse
    {
        $this->scope->authorizeRead($request->user(), $studyProgram);
        $s = $this->stage($studyProgram, $period, $stage);

        return response()->json(['data' => $this->documents->forStage($s)->map(fn ($d) => self::present($d))->values()]);
    }

    /** POST CP/stages/{stage}/required-documents (AC1–AC3). */
    public function store(Request $request, int $studyProgram, int $period, int $stage): JsonResponse
    {
        $this->scope->authorizeEdit($request->user(), $studyProgram);
        $doc = $this->documents->create($this->stage($studyProgram, $period, $stage), $request->all());

        return response()->json(['data' => self::present($doc)], 201);
    }

    public function update(Request $request, int $studyProgram, int $period, int $requiredDocument): JsonResponse
    {
        $this->scope->authorizeEdit($request->user(), $studyProgram);
        [$doc, $stage] = $this->find($studyProgram, $period, $requiredDocument);

        return response()->json(['data' => self::present($this->documents->update($doc, $stage, $request->all()))]);
    }

    /** 409 bila periode sudah punya kelompok atau sudah ada unggahan. */
    public function destroy(Request $request, int $studyProgram, int $period, int $requiredDocument): Response
    {
        $this->scope->authorizeEdit($request->user(), $studyProgram);
        [$doc, $stage] = $this->find($studyProgram, $period, $requiredDocument);
        $this->documents->delete($doc, $stage);

        return response()->noContent();
    }

    private function stage(int $studyProgram, int $period, int $stage): Stage
    {
        $this->scope->period($studyProgram, $period);

        return Stage::query()->whereKey($stage)->where('study_program_id', $studyProgram)
            ->where('academic_period_id', $period)->firstOrFail();
    }

    /** @return array{0: RequiredDocument, 1: Stage} */
    private function find(int $studyProgram, int $period, int $requiredDocument): array
    {
        $this->scope->period($studyProgram, $period);
        $doc = RequiredDocument::query()->findOrFail($requiredDocument);
        $stage = Stage::query()->whereKey($doc->stage_id)->where('study_program_id', $studyProgram)
            ->where('academic_period_id', $period)->firstOrFail();

        return [$doc, $stage];
    }

    /** @return array<string, mixed> */
    public static function present(RequiredDocument $d): array
    {
        return [
            'id' => $d->id,
            'stage_id' => $d->stage_id,
            'name' => $d->name,
            'allowed_formats' => RequiredDocumentService::normalizeFormats($d->allowed_formats),
            'max_size_mb' => $d->max_size_mb,
            'scope' => $d->scope,
            'is_required' => $d->is_required,
            'turnitin_limit' => $d->turnitin_limit,
            'genai_limit' => $d->genai_limit,
            'is_active' => $d->is_active,
        ];
    }
}
