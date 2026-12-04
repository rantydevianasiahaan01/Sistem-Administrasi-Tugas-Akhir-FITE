<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Http\Controllers;

use App\Modules\Modul1\Features\MasterData\Models\StudyProgram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /study-programs (semua peran). Prodi ditambah lewat seeder, bukan lewat API. */
final class StudyProgramController
{
    public function index(Request $request): JsonResponse
    {
        $programs = StudyProgram::query()
            ->when(! $request->boolean('include_inactive'), fn ($q) => $q->where('is_active', true))
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'is_active']);

        return response()->json(['data' => $programs]);
    }
}
