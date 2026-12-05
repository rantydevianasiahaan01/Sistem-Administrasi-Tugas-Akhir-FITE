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
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi asli ReadinessService (kesiapan maju, FR-M06; dibaca gerbang pengajuan Modul 2):
 * 1. pembimbing sudah dipublikasikan,
 * 2. bimbingan valid (MoM disetujui) ≥ minimum di konfigurasi prodi (parameter min_guidance.count),
 * 3. dokumen wajib tahap disetujui pembimbing,
 * 4. Turnitin/GenAI dokumen berbatas divalidasi Koordinator (lulus).
 * Dihitung dari data asli untuk semua kelompok, sehingga kelompok baru tidak lagi memicu
 * "Kelompok dengan id … tidak ditemukan" dari data contoh (Fake).
 */
final class DatabaseReadinessService implements ReadinessService
{
    private const DEFAULT_MINIMUM = 8;

    public function __construct(
        private readonly GroupAccessGate $groups,
        private readonly ConfigurationReader $config,
        private readonly DocumentReader $documents,
    ) {}

    public function evaluate(int $groupId, int $stageId): GroupReadiness
    {
        $group = $this->groups->summary($groupId);             // 404 bila kelompok tidak ada
        $snapshot = $this->config->snapshotForGroup($groupId);
        $snapshot->stage($stageId);                             // 404 bila tahap tidak ada di snapshot

        $min = (int) ($snapshot->parameters['min_guidance']['count'] ?? self::DEFAULT_MINIMUM);
        $valid = DB::table('minutes_of_meetings')->where('ta_group_id', $groupId)->where('status', 'approved')->count();
        $guidanceOk = $valid >= $min;

        $docs = $this->documents->forStage($groupId, $stageId);
        $docsFor = fn (int $studentId) => array_values(array_filter($docs, fn ($d) => $d->studentId === null || $d->studentId === $studentId));

        $reasons = [];
        if (! $group->supervisorsPublished) {
            $reasons[] = new Reason('supervisors_not_published', 'Pembimbing kelompok belum dipublikasikan.');
        }
        if (! $guidanceOk) {
            $reasons[] = new Reason('guidance_minimum', "Bimbingan valid baru $valid dari minimal $min.");
        }

        $members = [];
        $anyDocMissing = false;
        $anySimilarityPending = false;
        foreach ($group->members as $m) {
            $mine = $docsFor($m->studentId);
            $docsOk = $mine !== [] && collect($mine)->every(fn ($d) => $d->status === SubmissionStatus::Approved);
            $withLimit = array_filter($mine, fn ($d) => $d->similarity !== null || $d->status !== SubmissionStatus::NotUploaded);
            $simOk = collect($withLimit)->every(fn ($d) => $d->similarity === null || ($d->similarity->validation === 'pass' && ! $d->similarity->exceedsLimit));
            $anyDocMissing = $anyDocMissing || ! $docsOk;
            $anySimilarityPending = $anySimilarityPending || ! $simOk;

            $members[] = new MemberReadiness(
                studentId: $m->studentId,
                name: $m->name,
                ready: $group->supervisorsPublished && $guidanceOk && $docsOk && $simOk,
                checks: [
                    new ReadinessCheck('guidance_minimum', "Bimbingan valid minimal $min kali", $guidanceOk, "$valid dari $min"),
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
