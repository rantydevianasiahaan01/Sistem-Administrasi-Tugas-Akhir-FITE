<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Http\Controllers;

use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Files\SignedFileUrl;
use App\Modules\Modul1\Contracts\Configuration\StageDirectory;
use App\Modules\Modul1\Features\Files\Http\Resources\FileResource;
use App\Modules\Modul1\Features\Files\Services\DatabaseFileAccessService;
use App\Modules\Modul1\Features\Files\Services\FileNaming;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * /files/{file} (FR-M00-05; Route API v3 §4.4). Tidak ada endpoint unggah umum: setiap
 * fitur mengunggah lewat endpoint-nya sendiri lalu memanggil FileStorageService.
 */
final class FileController
{
    public function __construct(
        private readonly DatabaseFileAccessService $access,
        private readonly FileNaming $naming,
        private readonly StageDirectory $stages,
    ) {}

    /** Metadata: pengunggah, tahap, versi (dan versi aktif rangkaiannya), waktu, checksum. */
    public function show(Request $request, int $file): FileResource
    {
        $userId = (int) $request->user()->id;
        $row = $this->access->authorize($file, $userId, FileAction::View);

        return new FileResource($row, [
            'stage' => $row->stage_id !== null ? $this->stages->find($row->stage_id) : null,
            'versions' => $this->naming->versions($row->seriesName(), $row->ta_group_id, $row->stage_id),
            'can_download' => $this->access->canDownload($row->id, $userId),
        ]);
    }

    /** AC3: URL bertanda tangan + `expires_at` (5 menit, BR-42). */
    public function downloadUrl(Request $request, int $file): JsonResponse
    {
        return $this->signed($this->access->downloadUrl($file, (int) $request->user()->id));
    }

    /** FR-M05-06 (Should): URL pratinjau inline. */
    public function previewUrl(Request $request, int $file): JsonResponse
    {
        return $this->signed($this->access->previewUrl($file, (int) $request->user()->id));
    }

    private function signed(SignedFileUrl $signed): JsonResponse
    {
        return response()->json(['data' => [
            'url' => $signed->url,
            'expires_at' => $signed->expiresAt->format(DATE_ATOM),
        ]]);
    }
}
