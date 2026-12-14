<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Examiners;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use Illuminate\Validation\ValidationException;

interface ExaminerAssignmentService
{
    /**
     * @throws ExaminerConflictException penguji adalah pembimbing kelompok (BR-33)
     * @throws NotAuthorizedException aktor bukan Koordinator prodi kelompok
     * @throws ResourceNotFoundException kelompok tidak ada
     * @throws ValidationException Penguji 1 = Penguji 2, atau bukan dosen aktif prodi
     */
    public function assign(int $groupId, int $examiner1Id, int $examiner2Id, int $actorId): ExaminerAssignment;

    public function current(int $groupId): ?ExaminerAssignment;
}
