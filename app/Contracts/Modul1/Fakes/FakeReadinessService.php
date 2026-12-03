<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Readiness\GroupReadiness;
use App\Contracts\Modul1\Readiness\MemberReadiness;
use App\Contracts\Modul1\Readiness\ReadinessCheck;
use App\Contracts\Modul1\Readiness\ReadinessService;
use DateTimeImmutable;

/**
 * Hasil siap maju dihitung dari SampleData:
 *  - TAIF-1, TAIF-4: siap.
 *  - TAIF-2: belum siap, 2 alasan (bimbingan 6/8, Turnitin belum divalidasi).
 *  - TAIF-3: belum siap (pembimbing belum dipublikasikan, bimbingan 0/8, dokumen belum ada).
 */
final class FakeReadinessService implements ReadinessService
{
    public function evaluate(int $groupId, int $stageId): GroupReadiness
    {
        $g = SampleData::group($groupId)
            ?? throw ResourceNotFoundException::for('Kelompok', $groupId);

        if (! isset(SampleData::REQUIRED_DOCUMENTS[$stageId])) {
            throw ResourceNotFoundException::for('Tahap', $stageId);
        }

        $min = SampleData::GUIDANCE_MINIMUM;
        $guidanceOk = $g['guidance'] >= $min;
        $documentsOk = $groupId !== 2 && $groupId !== 3;
        $similarityOk = $groupId !== 2 && $groupId !== 3;
        $docFile = SampleData::documentFileId($groupId, SampleData::REQUIRED_DOCUMENTS[$stageId][0][0]);

        $members = [];
        foreach ($g['members'] as $studentId) {
            $checks = [
                new ReadinessCheck('guidance_minimum', "Bimbingan valid minimal $min kali", $guidanceOk, "{$g['guidance']} dari $min"),
                new ReadinessCheck('documents_approved', 'Dokumen tahap disetujui pembimbing', $documentsOk, null, $documentsOk ? [$docFile] : []),
                new ReadinessCheck('similarity_validated', 'Turnitin/GenAI divalidasi Koordinator', $similarityOk, null),
            ];
            $members[] = new MemberReadiness(
                $studentId,
                SampleData::userName($studentId),
                $guidanceOk && $documentsOk && $similarityOk,
                $checks,
            );
        }

        $reasons = [];
        if (! $g['published']) {
            $reasons[] = new Reason('supervisors_not_published', 'Pembimbing kelompok belum dipublikasikan.');
        }
        if (! $guidanceOk) {
            $reasons[] = new Reason('guidance_minimum', "Bimbingan valid baru {$g['guidance']} dari minimal $min.");
        }
        if ($groupId === 2) {
            $reasons[] = new Reason('similarity_not_validated', 'Hasil Turnitin belum divalidasi Koordinator TA.');
        }
        if ($groupId === 3) {
            $reasons[] = new Reason('documents_missing', 'Dokumen tahap belum diunggah.');
        }

        return new GroupReadiness(
            groupId: $groupId,
            stageId: $stageId,
            ready: $reasons === [],
            members: $members,
            reasons: $reasons,
            evaluatedAt: new DateTimeImmutable,
        );
    }
}
