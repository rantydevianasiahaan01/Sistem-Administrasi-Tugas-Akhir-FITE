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
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul2\Assessment\AssessmentPhase;
use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Modules\Modul1\Contracts\Configuration\StageDirectory;
use App\Modules\Modul1\Contracts\Guidance\GuidanceProgressReader;
use App\Modules\Modul1\Contracts\WeeklyReports\WeeklyReportReader;
use DateTimeImmutable;

/**
 * Implementasi asli ReadinessService (FR-M05-08, dibaca gerbang pengajuan Modul 2). Selalu dihitung ulang.
 * Syarat per anggota (Surat Pernyataan Siap Maju):
 *  1. pembimbing kelompok sudah dipublikasikan (syarat kelompok),
 *  2. bimbingan valid mahasiswa ≥ minimum MoM tahap (MoM disetujui + hadir, FR-M04-05),
 *  2b. LA mingguan kelompok yang divalidasi Koordinator TA ≥ minimum LA tahap (0 = tidak disyaratkan).
 *     Minimum ditentukan Koordinator TA per tahap utama (Konfigurasi Prodi › Tahapan TA) dan dihitung sejak tahap utama
 *     sebelumnya dilaksanakan (Modul 2) atau, bila belum ada, sejak jadwalnya ditutup di Timeline; tahap pertama: sejak awal.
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

        [$min, $minLa, $since, $sebelum] = $this->syaratTahap($groupId, $stageId, (int) ($snapshot->parameters['min_guidance']['count'] ?? self::DEFAULT_MINIMUM));
        $sejak = $sebelum !== null ? " sejak $sebelum" : '';
        $la = $minLa > 0 && app()->bound(WeeklyReportReader::class) ? app(WeeklyReportReader::class)->validatedCount($groupId, $since) : 0;
        $laOk = $minLa === 0 || $la >= $minLa;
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
        if (! $laOk) {
            $reasons[] = new Reason('la_minimum', "LA mingguan tervalidasi$sejak baru $la dari minimal $minLa.");
        }

        $members = [];
        $anyDocMissing = false;
        $anySimilarityPending = false;
        foreach ($group->members as $m) {
            $valid = $this->guidance->validCountSince($groupId, $m->studentId, $since);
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
                $reasons[] = new Reason('guidance_minimum', "{$m->name}: MoM disetujui$sejak baru $valid dari minimal $min.", $m->studentId);
            }
            if (! $formOk) {
                $reasons[] = new Reason('guidance_form_missing', "{$m->name}: formulir bimbingan $phaseLabel belum disetujui Koordinator TA.", $m->studentId);
            }

            $members[] = new MemberReadiness(
                studentId: $m->studentId,
                name: $m->name,
                ready: $group->supervisorsPublished && $guidanceOk && $laOk && $formOk && $docsOk && $simOk,
                checks: [
                    new ReadinessCheck('guidance_minimum', "MoM disetujui minimal $min", $guidanceOk, "$valid dari $min".$sejak),
                    ...($minLa > 0 ? [new ReadinessCheck('la_minimum', "LA mingguan tervalidasi minimal $minLa", $laOk, "$la dari $minLa".$sejak)] : []),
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

    /**
     * Minimum MoM & LA tahap serta batas hitungnya.
     *
     * @return array{0:int, 1:int, 2:?DateTimeImmutable, 3:?string} [minimum MoM, minimum LA, dihitung setelah, nama tahap sebelumnya]
     */
    private function syaratTahap(int $groupId, int $stageId, int $momBawaan): array
    {
        if (! app()->bound(StageDirectory::class)) {
            return [$momBawaan, 0, null, null];
        }
        $dir = app(StageDirectory::class);
        $ref = $dir->find($stageId);
        if ($ref === null) {
            return [$momBawaan, 0, null, null];
        }
        $utama = array_values(array_filter($dir->forPeriod($ref->periodId), fn ($s) => $s->parentId === null && $s->order < $ref->order));
        $sebelum = $utama === [] ? null : end($utama);
        $since = null;
        if ($sebelum !== null) {
            try {
                foreach (app(AssessmentStatusProvider::class)->forGroup($groupId) as $st) {
                    if ($st->stageId === $sebelum->id && $st->phase === AssessmentPhase::Completed) {
                        $since = $st->scheduledAt;
                    }
                }
            } catch (\Throwable) {
                // Modul 2 belum tersedia: pakai jadwal Timeline
            }
            if ($since === null && app()->bound(TimelineWindowService::class)) {
                try {
                    $since = app(TimelineWindowService::class)->windowForStage($groupId, $sebelum->id)->normalCloseAt;
                } catch (\Throwable) {
                    $since = null; // tahap sebelumnya belum dijadwalkan: dihitung sejak awal
                }
            }
        }

        return [$ref->minMom ?? $momBawaan, $ref->minLa ?? 0, $since, $since !== null ? $sebelum->name : null];
    }
}
