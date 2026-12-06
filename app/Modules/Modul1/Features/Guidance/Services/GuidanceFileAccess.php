<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Hak akses file Form MoM (minutes_of_meetings.file_id) dan formulir bimbingan (guidance_forms.file_id):
 * anggota, pembimbing kelompok, Koordinator prodi; BAAF untuk formulir bimbingan (Route API §8.5).
 */
final class GuidanceFileAccess implements FileAccessResolver
{
    public function __construct(private readonly GroupAccessGate $groups) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $groupId = DB::table('minutes_of_meetings')->where('file_id', $fileId)->value('ta_group_id');
        $isForm = false;
        if ($groupId === null) {
            $groupId = DB::table('guidance_forms')->where('file_id', $fileId)->value('ta_group_id');
            $isForm = $groupId !== null;
        }
        if ($groupId === null) {
            return null;
        }
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return false;
        }
        $g = (int) $groupId;
        if ($isForm && $user->isBaaf()) {
            return true;
        }

        return $this->groups->isMember($g, $userId) || $this->groups->isPrimarySupervisor($g, $userId)
            || $this->groups->isSecondarySupervisor($g, $userId) || $this->groups->isCoordinatorOf($g, $userId);
    }
}
