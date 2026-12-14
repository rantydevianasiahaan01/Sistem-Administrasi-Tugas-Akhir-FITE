<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Examiners\ExaminerAssignment;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerConflictException;
use DateTimeImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan penetapan di memori (per instance). Kelompok 4 (TAIF-4) sudah
 * punya penguji D3/D4 sejak awal.
 */
final class FakeExaminerAssignmentService implements ExaminerAssignmentService
{
    /** @var array<int, ExaminerAssignment> */
    private array $assignments = [];

    public function __construct()
    {
        foreach (SampleData::GROUPS as $groupId => $g) {
            if ($g['examiners'] !== null) {
                $this->assignments[$groupId] = new ExaminerAssignment(
                    $groupId,
                    $g['examiners'][0],
                    $g['examiners'][1],
                    SampleData::K1,
                    new DateTimeImmutable('2026-11-20 09:00:00'),
                );
            }
        }
    }

    public function assign(int $groupId, int $examiner1Id, int $examiner2Id, int $actorId): ExaminerAssignment
    {
        $g = SampleData::group($groupId)
            ?? throw ResourceNotFoundException::for('Kelompok', $groupId);

        if ($actorId !== SampleData::K1) {
            throw NotAuthorizedException::for('menetapkan penguji kelompok ini');
        }

        if ($examiner1Id === $examiner2Id) {
            throw ValidationException::withMessages(['examiner_2_id' => 'Penguji 1 dan Penguji 2 harus berbeda.']);
        }
        foreach (['examiner_1_id' => $examiner1Id, 'examiner_2_id' => $examiner2Id] as $field => $id) {
            if (! in_array($id, SampleData::LECTURERS, true)) {
                throw ValidationException::withMessages([$field => 'Penguji harus dosen aktif di prodi kelompok.']);
            }
        }

        $reasons = [];
        foreach ([$examiner1Id, $examiner2Id] as $id) {
            if ($id === $g['primary'] || $id === $g['secondary']) {
                $reasons[] = new Reason('examiner_is_supervisor', SampleData::userName($id).' adalah pembimbing kelompok ini.');
            }
        }
        if ($reasons !== []) {
            throw new ExaminerConflictException('Penguji tidak boleh pembimbing kelompok yang sama (BR-33).', $reasons);
        }

        return $this->assignments[$groupId] = new ExaminerAssignment(
            $groupId,
            $examiner1Id,
            $examiner2Id,
            $actorId,
            new DateTimeImmutable,
        );
    }

    public function current(int $groupId): ?ExaminerAssignment
    {
        return $this->assignments[$groupId] ?? null;
    }
}
