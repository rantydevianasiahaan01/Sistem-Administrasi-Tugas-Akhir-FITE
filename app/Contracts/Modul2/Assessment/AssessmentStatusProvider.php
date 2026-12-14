<?php

declare(strict_types=1);

namespace App\Contracts\Modul2\Assessment;

interface AssessmentStatusProvider
{
    /** @return list<StageAssessmentStatus> */
    public function forGroup(int $groupId): array;

    /**
     * @param  list<int>  $groupIds
     * @return array<int, list<StageAssessmentStatus>> dikunci `groupId`
     */
    public function forGroups(array $groupIds): array;
}
