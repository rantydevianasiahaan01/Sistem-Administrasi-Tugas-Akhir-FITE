<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Modules\Modul1\Contracts\Documents\CoordinatorDocumentQueue;
use App\Modules\Modul1\Features\Documents\Models\DocumentSubmission;
use App\Modules\Modul1\Features\Documents\Models\SimilarityCheck;

final class DatabaseCoordinatorDocumentQueue implements CoordinatorDocumentQueue
{
    public function waitingCounts(array $groupIds): array
    {
        $n = $groupIds === [] ? collect() : DocumentSubmission::query()->whereIn('ta_group_id', $groupIds)->where('status', 'pending_coordinator')
            ->selectRaw('ta_group_id, count(*) as n')->groupBy('ta_group_id')->pluck('n', 'ta_group_id');

        return array_combine($groupIds, array_map(fn (int $id) => (int) ($n[$id] ?? 0), $groupIds)) ?: [];
    }

    public function similarityWaitingCount(array $groupIds): int
    {
        return $groupIds === [] ? 0 : SimilarityCheck::query()->whereIn('ta_group_id', $groupIds)->where('status', 'pending')->count();
    }
}
