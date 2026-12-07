<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Documents\Services;

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SimilarityResult;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Documents\SubmittedDocument;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Shared\Support\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi asli DocumentReader (Spesifikasi Kontrak §3.x, FR-M05): checklist dokumen wajib tahap
 * dari snapshot konfigurasi kelompok, digabung dengan document_submissions dan similarity_checks.
 * Item yang belum diunggah tetap dikembalikan dengan status NotUploaded (id 0).
 * Berlaku untuk SEMUA kelompok di database (Fake hanya mengenal kelompok contoh).
 */
final class DatabaseDocumentReader implements DocumentReader
{
    public function __construct(
        private readonly ConfigurationReader $config,
        private readonly GroupAccessGate $groups,
        private readonly RequestMemo $memo,
    ) {}

    public function forStage(int $groupId, int $stageId): array
    {
        return $this->memo->remember("documents.$groupId.$stageId", fn () => $this->load($groupId, $stageId));
    }

    /** @return array<mixed> */
    private function load(int $groupId, int $stageId): array
    {
        $required = $this->config->requiredDocumentsForStage($groupId, $stageId);
        if ($required === []) {
            return [];
        }
        $members = array_map(fn ($m) => $m->studentId, $this->groups->summary($groupId)->members);

        $subs = DB::table('document_submissions')
            ->where('ta_group_id', $groupId)
            ->whereIn('required_document_id', array_map(fn ($d) => $d->id, $required))
            ->orderBy('id')
            ->get()
            ->keyBy(fn ($s) => $s->required_document_id.'-'.($s->student_id ?? 0)); // baris terakhir menang

        $sims = $subs->isEmpty() ? collect() : DB::table('similarity_checks')
            ->whereIn('document_submission_id', $subs->pluck('id'))
            ->orderBy('id')
            ->get()
            ->keyBy('document_submission_id');

        $result = [];
        foreach ($required as $doc) {
            $students = $doc->scope === 'per_student' ? $members : [null];
            foreach ($students as $studentId) {
                $row = $subs->get($doc->id.'-'.($studentId ?? 0));
                $sim = $row !== null ? $sims->get($row->id) : null;

                $result[] = new SubmittedDocument(
                    id: (int) ($row->id ?? 0),
                    requiredDocumentId: $doc->id,
                    name: $doc->name,
                    studentId: $studentId,
                    fileId: $row?->file_id !== null ? (int) $row->file_id : null,
                    status: $row !== null ? (SubmissionStatus::tryFrom((string) $row->status) ?? SubmissionStatus::NotUploaded) : SubmissionStatus::NotUploaded,
                    similarity: $sim === null ? null : new SimilarityResult(
                        turnitinPercent: (float) $sim->turnitin_percent,
                        genaiPercent: (float) $sim->genai_percent,
                        exceedsLimit: ($doc->turnitinLimit !== null && (float) $sim->turnitin_percent > $doc->turnitinLimit)
                            || ($doc->genaiLimit !== null && (float) $sim->genai_percent > $doc->genaiLimit),
                        validation: match ($sim->status) {
                            'passed' => 'pass', 'failed' => 'fail', default => 'pending'
                        },
                        turnitinProofFileId: (int) $sim->turnitin_proof_file_id,
                        genaiProofFileId: (int) $sim->genai_proof_file_id,
                    ),
                );
            }
        }

        return $result;
    }
}
