<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Controllers;

use App\Modules\Modul1\Features\Configuration\Services\ConfigurationCopier;
use App\Modules\Modul1\Features\Configuration\Services\ConfigurationScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** POST CP/copy-config (Route API §5, FR-M01-08): body source_period_id, overwrite. 409 bila tujuan berisi. */
final class CopyConfigController
{
    public function __invoke(Request $request, int $studyProgram, int $period, ConfigurationCopier $copier, ConfigurationScope $scope): JsonResponse
    {
        if (! $scope->canEdit($request->user(), $studyProgram)) {
            throw new AccessDeniedHttpException('Hanya Koordinator TA prodi ini yang dapat menyalin konfigurasi.');
        }
        $data = $request->validate(['source_period_id' => ['required', 'integer'], 'overwrite' => ['sometimes', 'boolean']]);
        $scope->period($studyProgram, $period);

        return response()->json(['data' => ['copied' => $copier->copy($studyProgram, (int) $data['source_period_id'], $period, (bool) ($data['overwrite'] ?? false))]]);
    }
}
