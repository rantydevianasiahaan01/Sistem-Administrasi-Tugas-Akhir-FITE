<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Examiners\ExaminerCandidate;
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;

final class FakeExaminerCandidateProvider implements ExaminerCandidateProvider
{
    public function candidatesFor(int $groupId): array
    {
        $g = SampleData::group($groupId)
            ?? throw ResourceNotFoundException::for('Kelompok', $groupId);

        $candidates = [];
        foreach (SampleData::LECTURERS as $lecturerId) {
            if ($lecturerId === $g['primary'] || $lecturerId === $g['secondary']) {
                continue;
            }
            $candidates[] = new ExaminerCandidate(
                lecturerId: $lecturerId,
                name: SampleData::userName($lecturerId),
                username: SampleData::loginOf($lecturerId),
                activeExaminingCount: $this->examiningCount($lecturerId),
            );
        }

        usort($candidates, static fn (ExaminerCandidate $a, ExaminerCandidate $b): int => strcmp($a->name, $b->name));

        return $candidates;
    }

    private function examiningCount(int $lecturerId): int
    {
        $count = 0;
        foreach (SampleData::GROUPS as $g) {
            if ($g['examiners'] !== null && in_array($lecturerId, $g['examiners'], true)) {
                $count++;
            }
        }

        return $count;
    }
}
