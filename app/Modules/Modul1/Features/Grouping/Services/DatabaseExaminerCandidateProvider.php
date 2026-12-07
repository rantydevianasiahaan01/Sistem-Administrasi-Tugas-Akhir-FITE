<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Examiners\ExaminerCandidate;
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;

/**
 * Implementasi asli kontrak publik ExaminerCandidateProvider (Spesifikasi Kontrak §3.3; UC-M03-21;
 * Route API §11 langkah 3–4). Dipakai Modul 2 untuk `GET /groups/{group}/examiner-candidates`.
 *
 * Calon = akun Dosen aktif prodi kelompok, tanpa Pembimbing 1/2 aktif kelompok itu (BR-33), urut nama.
 * `activeExaminingCount` = jumlah penugasan penguji aktif dosen itu di semua kelompok (beban uji).
 */
final class DatabaseExaminerCandidateProvider implements ExaminerCandidateProvider
{
    public function candidatesFor(int $groupId): array
    {
        $group = Group::query()->find($groupId, ['id', 'study_program_id'])
            ?? throw ResourceNotFoundException::for('Kelompok', $groupId);

        $supervisors = GroupLecturer::query()->where('ta_group_id', $groupId)->where('is_active', true)
            ->whereIn('role', ['supervisor_1', 'supervisor_2'])->pluck('lecturer_id')->all();

        $lecturers = User::query()
            ->where('account_type', AccountType::Lecturer)->where('is_active', true)->where('can_examine', true)
            ->where('study_program_id', $group->study_program_id)
            ->whereNotIn('id', $supervisors)
            ->orderBy('name')->orderBy('id')
            ->get(['id', 'name', 'username']);

        $load = GroupLecturer::query()->where('is_active', true)->whereIn('role', ['examiner_1', 'examiner_2'])
            ->whereIn('lecturer_id', $lecturers->pluck('id'))
            ->selectRaw('lecturer_id, count(*) as total')->groupBy('lecturer_id')
            ->pluck('total', 'lecturer_id');

        return $lecturers->map(fn (User $u) => new ExaminerCandidate(
            lecturerId: $u->id,
            name: $u->name,
            username: $u->username,
            activeExaminingCount: (int) ($load[$u->id] ?? 0),
        ))->values()->all();
    }
}
