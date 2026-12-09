<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Models\User;
use App\Shared\Navigation\Menu;

/**
 * Isi GET /me (Route API §4.1; FR-M00-01, FR-M03-10): profil, peran global,
 * prodi, kelompok TA (mahasiswa), must_change_password, dan menus[] sesuai peran.
 *
 * Data lintas fitur hanya lewat kontrak publik (R2): prodi dari PeriodReader,
 * kelompok dari GroupAccessGate (implementasi asli fitur Grouping).
 * Menu "Anak Penguji" hanya muncul bila dosen punya penugasan penguji aktif.
 */
final class ProfileBuilder
{
    // Menu sidebar mengarah ke halaman Anak Penguji Modul 2 (Figma M06 › Penguji 2).
    private const EXAMINED_GROUPS_ROUTE = 'm2.examination.index';

    public function __construct(
        private readonly PeriodReader $periods,
        private readonly GroupAccessGate $groups,
    ) {}

    /** @return array<string, mixed> */
    public function build(User $user): array
    {
        $role = $user->account_type?->roleName();
        $summaries = $role === null || $user->account_type === AccountType::Baaf
            ? []
            : $this->groups->summariesFor($user->id);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'class' => $user->class,
            'account_type' => $user->account_type?->value,
            'role' => $role,
            'role_label' => $user->account_type?->label(),
            'study_program' => $this->studyProgram($user->study_program_id),
            'is_active' => (bool) $user->is_active,
            'must_change_password' => (bool) $user->must_change_password,
            'group' => $user->account_type === AccountType::Student ? $this->memberGroup($user->id, $summaries) : null,
            'menus' => $this->menus($role, $this->isExaminer($user->id, $summaries)),
        ];
    }

    /** @return array{id: int, code: string, name: string}|null */
    private function studyProgram(?int $id): ?array
    {
        if ($id === null) {
            return null;
        }

        try {
            $p = $this->periods->studyProgram($id);
        } catch (ResourceNotFoundException) {
            return null;
        }

        return ['id' => $p->id, 'code' => $p->code, 'name' => $p->name];
    }

    /**
     * @param  list<GroupSummary>  $summaries
     * @return array<string, mixed>|null
     */
    private function memberGroup(int $userId, array $summaries): ?array
    {
        foreach ($summaries as $g) {
            if ($this->groups->isMember($g->id, $userId)) {
                return [
                    'id' => $g->id,
                    'name' => $g->name,
                    'official_code' => $g->officialCode,
                    'current_title' => $g->currentTitle,
                    'room_stage' => $g->roomStage,
                    'supervisors_published' => $g->supervisorsPublished,
                ];
            }
        }

        return null;
    }

    /** @param list<GroupSummary> $summaries */
    private function isExaminer(int $userId, array $summaries): bool
    {
        foreach ($summaries as $g) {
            if ($this->groups->isExaminer($g->id, $userId)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{label: string, icon: string, route: string, available: bool}> */
    private function menus(?string $role, bool $isExaminer): array
    {
        if ($role === null) {
            return [];
        }

        $menus = [];
        foreach (Menu::flatConfig($role) as $item) {
            if ($item['route'] === self::EXAMINED_GROUPS_ROUTE && ! $isExaminer) {
                continue;
            }
            $menus[] = [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'route' => $item['route'],
                'available' => app('router')->has($item['route']),
            ];
        }

        return $menus;
    }
}
