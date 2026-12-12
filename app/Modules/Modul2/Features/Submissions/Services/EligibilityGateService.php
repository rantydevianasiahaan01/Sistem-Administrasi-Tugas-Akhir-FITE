<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SubmissionStatus as DocumentSubmissionStatus;
use App\Contracts\Modul1\Documents\SubmittedDocument;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Readiness\GroupReadiness;
use App\Contracts\Modul1\Readiness\ReadinessCheck;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Modules\Modul2\Features\Submissions\Data\GateCheckItem;
use App\Modules\Modul2\Features\Submissions\Data\GateCheckResult;
use DateTimeImmutable;
use Throwable;

/**
 * F06.2 (UC-02): Pemeriksaan gate otomatis kelayakan maju seminar/sidang
 * berdasarkan kontrak ReadinessService, DocumentReader, dan GroupAccessGate dari Modul 1.
 * Satu-satunya sumber kelayakan: halaman Pengajuan dan Dashboard Mahasiswa memakai hasil yang sama.
 */
final class EligibilityGateService
{
    public const SERVICE_ERROR_MESSAGE = 'Layanan kesiapan maju Modul 1 sedang tidak merespons. Pengajuan tidak dapat diteruskan saat ini, silakan coba kembali beberapa saat lagi.';

    public function __construct(
        private readonly ReadinessService $readiness,
        private readonly DocumentReader $documents,
        private readonly GroupAccessGate $groups,
    ) {}

    /**
     * @throws ResourceNotFoundException
     */
    public function evaluate(
        int $groupId,
        int $stageId,
        int $cycle = 1,
        ?string $simulationScenario = null,
    ): GateCheckResult {
        try {
            $groupReadiness = $this->readiness->evaluate($groupId, $stageId);
        } catch (ResourceNotFoundException $e) {
            throw $e;
        } catch (Throwable) {
            return new GateCheckResult(
                cycle: $cycle,
                documentsComplete: false,
                similarityPassed: false,
                guidanceSufficient: false,
                passed: false,
                serviceAvailable: false,
                items: [],
                missingRequirements: [
                    new Reason('readiness_service_unavailable', self::SERVICE_ERROR_MESSAGE),
                ],
                members: [],
                checkedAt: new DateTimeImmutable,
                errorMessage: self::SERVICE_ERROR_MESSAGE,
            );
        }

        $stageDocuments = $this->safeDocuments($groupId, $stageId);

        $documentsComplete = $this->checkPassed($groupReadiness, 'documents_approved', [
            'documents_missing',
            'documents_not_approved',
            'supervisors_not_published',
        ]);

        $similarityPassed = $this->checkPassed($groupReadiness, 'similarity_validated', [
            'similarity_not_validated',
            'similarity_exceeded',
        ]);

        $guidanceSufficient = $this->checkPassed($groupReadiness, 'guidance_minimum', [
            'guidance_minimum',
        ]);

        $formApproved = $this->checkPassed($groupReadiness, 'guidance_form', [
            'guidance_form_missing',
        ]);

        $examinersAssigned = $this->examinersAssigned($groupId);

        $docDetailOverride = null;
        $simDetailOverride = null;
        $bimDetailOverride = null;
        $missing = $groupReadiness->reasons;

        $scenario = ($simulationScenario !== null && app()->environment(['local', 'testing']))
            ? strtolower(trim($simulationScenario))
            : '';

        if (in_array($scenario, ['gate-gagal', 'gagal', 'similarity'], true)) {
            $similarityPassed = false;
            $simDetailOverride = 'Similarity 24% melebihi batas 20% · perbaiki dokumen di Modul 1';
            $missing = [
                ...array_values(array_filter(
                    $missing,
                    static fn (Reason $r): bool => ! in_array($r->code, ['similarity_not_validated', 'similarity_exceeded'], true),
                )),
                new Reason('similarity_exceeded', $simDetailOverride),
            ];
        } elseif ($scenario === 'bimbingan') {
            $guidanceSufficient = false;
            $bimDetailOverride = 'Bimbingan valid baru 6 dari minimal 8.';
            $missing = [
                ...array_values(array_filter(
                    $missing,
                    static fn (Reason $r): bool => $r->code !== 'guidance_minimum',
                )),
                new Reason('guidance_minimum', $bimDetailOverride),
            ];
        } elseif ($scenario === 'dokumen') {
            $documentsComplete = false;
            $docDetailOverride = 'Proposal TA belum diunggah di Modul 1 (Dokumen).';
            $missing = [
                ...array_values(array_filter(
                    $missing,
                    static fn (Reason $r): bool => ! in_array($r->code, ['documents_missing', 'documents_not_approved'], true),
                )),
                new Reason('documents_missing', $docDetailOverride),
            ];
        }

        $items = [
            new GateCheckItem(
                code: 'documents_complete',
                label: 'Dokumen wajib lengkap',
                passed: $documentsComplete,
                detail: $docDetailOverride ?? $this->describeDocuments($groupReadiness, $stageDocuments, $documentsComplete),
            ),
            new GateCheckItem(
                code: 'similarity_passed',
                label: 'Similarity lolos batas',
                passed: $similarityPassed,
                detail: $simDetailOverride ?? $this->describeSimilarity($groupReadiness, $stageDocuments, $similarityPassed),
            ),
            new GateCheckItem(
                code: 'guidance_sufficient',
                label: 'Bimbingan valid cukup',
                passed: $guidanceSufficient,
                detail: $bimDetailOverride ?? $this->describeGuidance($groupReadiness, $guidanceSufficient),
            ),
            new GateCheckItem(
                code: 'guidance_form',
                label: 'Formulir bimbingan disetujui',
                passed: $formApproved,
                detail: $formApproved
                    ? 'Formulir bimbingan seluruh anggota telah disetujui Koordinator TA.'
                    : $this->reasonMessage($missing, 'guidance_form_missing', 'Formulir bimbingan belum disetujui Koordinator TA.'),
            ),
            new GateCheckItem(
                code: 'examiners_assigned',
                label: 'Dosen penguji ditetapkan',
                passed: $examinersAssigned,
                detail: $examinersAssigned
                    ? 'Penguji 1 dan Penguji 2 telah ditetapkan Koordinator TA.'
                    : 'Koordinator TA belum menetapkan dan mempublikasikan dosen penguji.',
            ),
        ];

        if (! $documentsComplete && ! $this->hasReasonCode($missing, ['documents_missing', 'documents_not_approved', 'supervisors_not_published'])) {
            $missing[] = new Reason('documents_incomplete', 'Dokumen wajib tahap belum lengkap atau belum disetujui pembimbing.');
        }
        if (! $similarityPassed && ! $this->hasReasonCode($missing, ['similarity_not_validated', 'similarity_exceeded'])) {
            $missing[] = new Reason('similarity_not_validated', 'Pemeriksaan similarity (Turnitin & GenAI) belum divalidasi Koordinator TA.');
        }
        if (! $guidanceSufficient && ! $this->hasReasonCode($missing, ['guidance_minimum'])) {
            $missing[] = new Reason('guidance_minimum', 'Jumlah bimbingan valid mahasiswa belum memenuhi batas minimum.');
        }

        if (! $formApproved && ! $this->hasReasonCode($missing, ['guidance_form_missing'])) {
            $missing[] = new Reason('guidance_form_missing', 'Formulir bimbingan belum disetujui Koordinator TA.');
        }
        if (! $examinersAssigned) {
            $missing[] = new Reason('examiners_not_assigned', 'Koordinator TA belum menetapkan dan mempublikasikan dosen penguji.');
        }

        $passed = ($scenario === '' ? $groupReadiness->ready : true)
            && $documentsComplete
            && $similarityPassed
            && $guidanceSufficient
            && $formApproved
            && $examinersAssigned
            && $missing === [];

        return new GateCheckResult(
            cycle: $cycle,
            documentsComplete: $documentsComplete,
            similarityPassed: $similarityPassed,
            guidanceSufficient: $guidanceSufficient,
            passed: $passed,
            serviceAvailable: true,
            items: $items,
            missingRequirements: $missing,
            members: $groupReadiness->members,
            checkedAt: $groupReadiness->evaluatedAt,
        );
    }

    /** Penguji 1 dan Penguji 2 sudah ditetapkan pada kelompok yang pembimbingnya dipublikasikan. */
    private function examinersAssigned(int $groupId): bool
    {
        try {
            $group = $this->groups->summary($groupId);
        } catch (Throwable) {
            return false;
        }

        $roles = array_map(static fn ($lecturer): GroupRole => $lecturer->role, $group->lecturers);

        return $group->supervisorsPublished
            && in_array(GroupRole::Examiner1, $roles, true)
            && in_array(GroupRole::Examiner2, $roles, true);
    }

    /**
     * @param  list<Reason>  $reasons
     */
    private function reasonMessage(array $reasons, string $code, string $fallback): string
    {
        foreach ($reasons as $reason) {
            if ($reason->code === $code) {
                return $reason->message;
            }
        }

        return $fallback;
    }

    /**
     * @return list<SubmittedDocument>
     */
    private function safeDocuments(int $groupId, int $stageId): array
    {
        try {
            return $this->documents->forStage($groupId, $stageId);
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  list<string>  $blockingReasonCodes
     */
    private function checkPassed(GroupReadiness $readiness, string $checkCode, array $blockingReasonCodes): bool
    {
        if ($this->hasReasonCode($readiness->reasons, $blockingReasonCodes)) {
            return false;
        }

        if ($readiness->members === []) {
            return $readiness->ready;
        }

        foreach ($readiness->members as $member) {
            foreach ($member->checks as $check) {
                if ($check->code === $checkCode && ! $check->passed) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  list<Reason>  $reasons
     * @param  list<string>  $codes
     */
    private function hasReasonCode(array $reasons, array $codes): bool
    {
        foreach ($reasons as $reason) {
            if (in_array($reason->code, $codes, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<SubmittedDocument>  $docs
     */
    private function describeDocuments(GroupReadiness $readiness, array $docs, bool $passed): string
    {
        if (! $passed) {
            foreach ($readiness->reasons as $reason) {
                if (in_array($reason->code, ['supervisors_not_published', 'documents_missing', 'documents_not_approved'], true)) {
                    return $reason->message;
                }
            }

            return 'Masih terdapat dokumen wajib tahap yang belum diunggah atau belum disetujui pembimbing.';
        }

        if ($docs !== []) {
            $approved = count(array_filter(
                $docs,
                static fn (SubmittedDocument $d): bool => $d->status === DocumentSubmissionStatus::Approved,
            ));
            $total = count($docs);

            return "Seluruh dokumen tahap ({$approved}/{$total} item) telah diunggah dan disetujui pembimbing.";
        }

        return 'Seluruh dokumen wajib tahap telah lengkap dan disetujui pembimbing.';
    }

    /**
     * @param  list<SubmittedDocument>  $docs
     */
    private function describeSimilarity(GroupReadiness $readiness, array $docs, bool $passed): string
    {
        if (! $passed) {
            foreach ($readiness->reasons as $reason) {
                if (in_array($reason->code, ['similarity_not_validated', 'similarity_exceeded'], true)) {
                    return $reason->message;
                }
            }

            return 'Hasil pemeriksaan Turnitin/GenAI belum lolos atau belum divalidasi Koordinator TA.';
        }

        foreach ($docs as $doc) {
            if ($doc->similarity !== null && $doc->similarity->turnitinPercent !== null && $doc->similarity->genaiPercent !== null) {
                $turnitin = number_format($doc->similarity->turnitinPercent, 1, ',', '.');
                $genai = number_format($doc->similarity->genaiPercent, 1, ',', '.');

                return "Turnitin {$turnitin}% · GenAI {$genai}% · telah divalidasi Koordinator TA.";
            }
        }

        return 'Skor kemiripan Turnitin dan GenAI memenuhi batas dan telah divalidasi Koordinator TA.';
    }

    private function describeGuidance(GroupReadiness $readiness, bool $passed): string
    {
        if (! $passed) {
            foreach ($readiness->reasons as $reason) {
                if ($reason->code === 'guidance_minimum') {
                    return $reason->message;
                }
            }

            return 'Jumlah bimbingan valid mahasiswa belum mencapai batas minimum tahap.';
        }

        foreach ($readiness->members as $member) {
            foreach ($member->checks as $check) {
                if ($check instanceof ReadinessCheck && $check->code === 'guidance_minimum' && $check->detail !== null) {
                    return "Terpenuhi ({$check->detail} bimbingan valid per mahasiswa).";
                }
            }
        }

        return 'Jumlah bimbingan valid seluruh anggota kelompok telah memenuhi syarat minimum.';
    }
}
