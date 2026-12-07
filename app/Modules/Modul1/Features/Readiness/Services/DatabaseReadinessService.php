<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Readiness\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Readiness\GroupReadiness;
use App\Contracts\Modul1\Readiness\MemberReadiness;
use App\Contracts\Modul1\Readiness\ReadinessCheck;
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use DateTimeImmutable;

/**
 * Implementasi asli ReadinessService (FR-M05-08, dibaca gerbang pengajuan Modul 2). Selalu dihitung ulang.
 * Syarat per anggota (Surat Pernyataan Siap Maju):
 *  1. pembimbing kelompok sudah dipublikasikan (syarat kelompok),
 *  2. bimbingan valid mahasiswa ≥ minimum konfigurasi (MoM disetujui + hadir, FR-M04-05),
 *  3. formulir bimbingan fase tahap ini disetujui Koordinator (FR-M04-07),
 *  4. dokumen wajib tahap disetujui pembimbing (FR-M05-03),
 *  5–6. Turnitin dan GenAI dokumen berbatas divalidasi Lolos oleh Koordinator dan tidak melebihi batas (FR-M05-04).
 */
final class DatabaseReadinessService implements ReadinessService
{
    private const DEFAULT_MINIMUM = 8;

    public function __construct(
        private readonly GroupAccessGate $groups,
        private readonly ConfigurationReader $config,
        private readonly DocumentReader $documents,
        private readonly GuidanceProgressReader $guidance,
    ) {}

    public function evaluate(int $groupId, int $stageId): GroupReadiness
    {
        $group = $this->groups->summary($groupId);             // 404 bila kelompok tidak ada
        $snapshot = $this->config->snapshotForGroup($groupId);
        $stage = $snapshot->stage($stageId);                    // 404 bila tahap tidak ada di snapshot
        $phase = $stage->phase;
        $phaseLabel = $phase === 'ta_2' ? 'TA-II' : 'TA-I';

        $min = (int) ($snapshot->parameters['min_guidance']['count'] ?? self::DEFAULT_MINIMUM);
        $docs = $this->documents->forStage($groupId, $stageId);
        $limitedIds = [];
        foreach ($this->config->requiredDocumentsForStage($groupId, $stageId) as $rd) {
            if ($rd->turnitinLimit !== null || $rd->genaiLimit !== null) {
                $limitedIds[] = $rd->id;
            }
        }

        $reasons = [];
        if (! $group->supervisorsPublished) {
            $reasons[] = new Reason('supervisors_not_published', 'Pembimbing kelompok belum dipublikasikan.');
        }

        $members = [];
        $anyDocMissing = false;
        $anySimilarityPending = false;
        foreach ($group->members as $m) {
            $valid = $this->guidance->validCount($groupId, $m->studentId);
            $guidanceOk = $valid >= $min;
            $formOk = $this->guidance->formApproved($groupId, $m->studentId, $phase);

            $mine = array_values(array_filter($docs, fn ($d) => $d->studentId === null || $d->studentId === $m->studentId));
            $docsOk = $mine !== [] && collect($mine)->every(fn ($d) => $d->status === SubmissionStatus::Approved);
            // Dokumen berbatas Turnitin/GenAI wajib punya hasil yang divalidasi Lolos dan tidak melebihi batas.
            $limited = array_filter($mine, fn ($d) => in_array($d->requiredDocumentId, $limitedIds, true));
            $simOk = collect($limited)->every(fn ($d) => $d->similarity !== null
                && $d->similarity->validation === 'pass' && ! $d->similarity->exceedsLimit);
            $anyDocMissing = $anyDocMissing || ! $docsOk;
            $anySimilarityPending = $anySimilarityPending || ! $simOk;

            if (! $guidanceOk) {
                $reasons[] = new Reason('guidance_minimum', "{$m->name}: bimbingan valid baru $valid dari minimal $min.", $m->studentId);
            }
            if (! $formOk) {
                $reasons[] = new Reason('guidance_form_missing', "{$m->name}: formulir bimbingan $phaseLabel belum disetujui Koordinator TA.", $m->studentId);
            }

            $members[] = new MemberReadiness(
                studentId: $m->studentId,
                name: $m->name,
                ready: $group->supervisorsPublished && $guidanceOk && $formOk && $docsOk && $simOk,
                checks: [
                    new ReadinessCheck('guidance_minimum', "Bimbingan valid minimal $min kali", $guidanceOk, "$valid dari $min"),
                    new ReadinessCheck('guidance_form', "Formulir bimbingan $phaseLabel disetujui Koordinator", $formOk, $formOk ? 'Disetujui' : 'Belum disetujui'),
                    new ReadinessCheck('documents_approved', 'Dokumen tahap disetujui pembimbing', $docsOk,
                        $mine === [] ? 'Belum ada dokumen wajib untuk tahap ini.' : null,
                        array_values(array_filter(array_map(fn ($d) => $d->fileId, $mine)))),
                    new ReadinessCheck('similarity_validated', 'Turnitin/GenAI divalidasi Koordinator', $simOk, null),
                ],
            );
        }

        if ($anyDocMissing) {
            $reasons[] = new Reason('documents_missing', 'Dokumen tahap belum lengkap atau belum disetujui pembimbing.');
        }
        if ($anySimilarityPending) {
            $reasons[] = new Reason('similarity_not_validated', 'Hasil Turnitin/GenAI belum divalidasi Koordinator TA.');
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
