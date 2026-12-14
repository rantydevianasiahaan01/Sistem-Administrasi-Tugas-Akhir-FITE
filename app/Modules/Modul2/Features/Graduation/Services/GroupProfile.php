<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Shared\Navigation\Menu;
use Illuminate\Support\Facades\DB;

/**
 * Identitas kelompok untuk halaman BAAF M11 (Verifikasi Artefak, Penerbitan Surat): judul, bidang, anggota
 * (nama, NIM, kelas, inisial), dan pembimbing. Dibaca dari GroupSummary kontrak Modul 1 dan title_proposals.
 */
final class GroupProfile
{
    public function __construct(private readonly ArtifactChecklistReader $checklist) {}

    public function title(GroupSummary $summary): string
    {
        $title = $summary->currentTitle;

        if ($title === null || trim($title) === '') {
            $title = DB::table('title_proposals')->where('ta_group_id', $summary->id)->whereIn('status', ['approved', 'selected'])
                ->orderByDesc('id')->value('title');
        }

        return $title !== null && trim((string) $title) !== '' ? (string) $title : 'Judul Tugas Akhir';
    }

    public function field(int $groupId): string
    {
        $field = DB::table('title_proposals')->where('ta_group_id', $groupId)->whereIn('status', ['approved', 'selected'])
            ->orderByDesc('id')->value('field');

        return $field !== null && trim((string) $field) !== '' ? (string) $field : '—';
    }

    /** Abstrak arsip: deskripsi usulan judul yang disetujui, atau judul bila tidak ada. */
    public function abstract(GroupSummary $summary): string
    {
        $description = DB::table('title_proposals')->where('ta_group_id', $summary->id)->whereIn('status', ['approved', 'selected'])
            ->orderByDesc('id')->value('description');

        return $description !== null && trim((string) $description) !== '' ? (string) $description : $this->title($summary);
    }

    public function programCode(GroupSummary $summary): string
    {
        return $this->checklist->programCode($summary->studyProgramId);
    }

    /** @return list<array{id: int, name: string, nim: string, classLabel: string, initials: string}> */
    public function members(GroupSummary $summary): array
    {
        $classes = DB::table('users')->whereIn('id', array_map(static fn ($m): int => $m->studentId, $summary->members))->pluck('class', 'id');

        return array_values(array_map(static fn ($m): array => [
            'id' => $m->studentId,
            'name' => $m->name,
            'nim' => (string) $m->username,
            'classLabel' => (string) ($classes[$m->studentId] ?? '—'),
            'initials' => Menu::initials($m->name),
        ], $summary->members));
    }

    public function lecturerName(GroupSummary $summary, GroupRole $role): ?string
    {
        foreach ($summary->lecturers as $lecturer) {
            if ($lecturer->role === $role) {
                return $lecturer->name;
            }
        }

        return null;
    }
}
