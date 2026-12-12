<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SimilarityResult;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Documents\SubmittedDocument;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Shared\Support\RequestMemo;

/**
 * Implementasi asli kontrak publik DocumentReader (Spesifikasi Kontrak §3.10): seluruh item checklist
 * tahap termasuk yang belum diunggah, satu item per anggota untuk dokumen `per_student`, beserta hasil
 * similarity. Dipakai Readiness (M05-08) dan Modul 2 (berkas sidang). Kelompok/tahap tidak dikenal = [].
 */
final class DatabaseDocumentReader implements DocumentReader
{
    public function __construct(
        private readonly GroupAccessGate $groups,
        private readonly DocumentSubmissionService $submissions,
        private readonly RequestMemo $memo,
    ) {}

    public function forStage(int $groupId, int $stageId): array
    {
        // Lencana menu & kesiapan meminta checklist yang sama berkali-kali per halaman: muat sekali per request.
        return $this->memo->remember("documents.$groupId.$stageId", fn () => $this->load($groupId, $stageId));
    }

    /** @return list<SubmittedDocument> */
    private function load(int $groupId, int $stageId): array
    {
        try {
            $items = $this->submissions->checklist($this->groups->summary($groupId), $stageId);
        } catch (ResourceNotFoundException) {
            return [];
        }

        return array_map(function (array $i) {
            $s = $i['submission'];
            $c = $s->similarity;

            return new SubmittedDocument(
                id: $s->id,
                requiredDocumentId: $s->required_document_id,
                name: $i['required']->name,
                studentId: $s->student_id,
                // Kontrak publik tetap 4 status: draf belum dikirim = belum diunggah (berkasnya tidak dibagikan),
                // menunggu validasi Koordinator = masih dalam review.
                fileId: $s->status === 'draft' ? null : $s->file_id,
                status: match ($s->status) {
                    'draft' => SubmissionStatus::NotUploaded,
                    'pending_coordinator' => SubmissionStatus::PendingReview,
                    default => SubmissionStatus::from($s->status),
                },
                similarity: $c === null ? null : new SimilarityResult(
                    turnitinPercent: $c->turnitin_percent,
                    genaiPercent: $c->genai_percent,
                    exceedsLimit: $c->exceedsLimit(),
                    validation: $c->validationLabel(),
                    turnitinProofFileId: $c->turnitin_proof_file_id,
                    genaiProofFileId: $c->genai_proof_file_id,
                ),
            );
        }, $items);
    }
}
