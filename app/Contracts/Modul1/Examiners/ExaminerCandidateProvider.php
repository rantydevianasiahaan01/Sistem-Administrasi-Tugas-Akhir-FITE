<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Examiners;

use App\Contracts\Modul1\Common\ResourceNotFoundException;

interface ExaminerCandidateProvider
{
    /**
     * Dosen aktif prodi kelompok, tanpa Pembimbing 1/2 kelompok itu, urut nama.
     *
     * @return list<ExaminerCandidate>
     *
     * @throws ResourceNotFoundException
     */
    public function candidatesFor(int $groupId): array;
}
