<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SimilarityResult;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Documents\SubmittedDocument;

/**
 * Checklist dokumen per tahap (SampleData::REQUIRED_DOCUMENTS).
 *  - TAIF-1, TAIF-4: semua disetujui, similarity lulus.
 *  - TAIF-2: dokumen utama menunggu review, Turnitin belum divalidasi.
 *  - TAIF-3: belum ada yang diunggah.
 * Dokumen per_student dibuat satu baris per anggota.
 */
final class FakeDocumentReader implements DocumentReader
{
    private const SUBMISSION_ID_BASE = 3000;

    public function forStage(int $groupId, int $stageId): array
    {
        $g = SampleData::group($groupId);
        if ($g === null || ! isset(SampleData::REQUIRED_DOCUMENTS[$stageId])) {
            return [];
        }

        $result = [];
        foreach (SampleData::REQUIRED_DOCUMENTS[$stageId] as [$docId, $name, , , $scope, $turnitin]) {
            $students = $scope === 'per_student' ? $g['members'] : [null];
            foreach ($students as $studentId) {
                $result[] = $this->document($groupId, $docId, $name, $studentId, $turnitin !== null);
            }
        }

        return $result;
    }

    private function document(int $groupId, int $docId, string $name, ?int $studentId, bool $hasSimilarity): SubmittedDocument
    {
        $status = match ($groupId) {
            3 => SubmissionStatus::NotUploaded,
            2 => $hasSimilarity ? SubmissionStatus::PendingReview : SubmissionStatus::Approved,
            default => SubmissionStatus::Approved,
        };

        $uploaded = $status !== SubmissionStatus::NotUploaded;

        $similarity = null;
        if ($hasSimilarity && $uploaded) {
            $pending = $groupId === 2;
            // similarity_checks mewajibkan kedua persentase dan kedua bukti (NOT NULL).
            $similarity = new SimilarityResult(
                turnitinPercent: $pending ? 18.0 : 12.5,
                genaiPercent: $pending ? 6.0 : 4.0,
                exceedsLimit: false,
                validation: $pending ? 'pending' : 'pass',
                turnitinProofFileId: SampleData::proofFileId('turnitin', $groupId, $docId),
                genaiProofFileId: SampleData::proofFileId('genai', $groupId, $docId),
            );
        }

        return new SubmittedDocument(
            id: self::SUBMISSION_ID_BASE + $groupId * 100 + $docId * 10 + ($studentId ?? 0),
            requiredDocumentId: $docId,
            name: $name,
            studentId: $studentId,
            fileId: $uploaded ? SampleData::documentFileId($groupId, $docId) : null,
            status: $status,
            similarity: $similarity,
        );
    }
}
