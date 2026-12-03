<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Http\Resources;

use App\Contracts\Modul1\Groups\GroupLecturer;
use App\Contracts\Modul1\Groups\GroupMember;
use App\Contracts\Modul1\Groups\GroupSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Kelompok untuk API (Route API §7.1): anggota, judul (current_title), pembimbing,
 * penguji, kode resmi. Sumber data: GroupSummary dari GroupAccessGate, supaya isi sama
 * dengan yang dibaca Modul 2.
 *
 * @mixin GroupSummary
 */
final class GroupResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var GroupSummary $g */
        $g = $this->resource;

        return [
            'id' => $g->id,
            'name' => $g->name,
            'official_code' => $g->officialCode,
            'study_program_id' => $g->studyProgramId,
            'period_id' => $g->periodId,
            'current_title' => $g->currentTitle,
            'room_stage' => $g->roomStage,
            'supervisors_published' => $g->supervisorsPublished,
            'members' => array_map(fn (GroupMember $m) => [
                'student_id' => $m->studentId, 'name' => $m->name, 'username' => $m->username,
            ], $g->members),
            'lecturers' => array_map(fn (GroupLecturer $l) => [
                'lecturer_id' => $l->lecturerId, 'name' => $l->name, 'role' => $l->role->value,
            ], $g->lecturers),
        ];
    }
}
