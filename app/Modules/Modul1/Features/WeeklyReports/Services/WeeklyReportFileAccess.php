<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\WeeklyReports\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Hak akses file LA: anggota, pembimbing, Koordinator prodi (penguji 403, Route API §8.4). */
final class WeeklyReportFileAccess implements FileAccessResolver
{
    public function __construct(private readonly GroupAccessGate $groups) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $groupId = DB::table('weekly_activity_reports')->where(fn ($q) => $q->where('file_id', $fileId)->orWhere('signed_file_id', $fileId))->value('ta_group_id');
        if ($groupId === null) {
            return null;
        }
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return false;
        }
        $g = (int) $groupId;

        return $this->groups->isMember($g, $userId) || $this->groups->isPrimarySupervisor($g, $userId)
            || $this->groups->isSecondarySupervisor($g, $userId) || $this->groups->isCoordinatorOf($g, $userId);
    }
}
