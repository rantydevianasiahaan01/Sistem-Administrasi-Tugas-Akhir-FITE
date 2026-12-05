<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use DateTimeImmutable;
use DateTimeZone;

/**
 * F08.6: berita acara dan keputusan hasil sidang oleh Ketua Sidang (Pembimbing 1).
 *
 * Spesifikasi v2.0: satu keputusan per jadwal dengan tiga kategori (AssessmentOutcome),
 * tanpa saran otomatis dan tanpa konfirmasi empat dosen.
 *
 * Logika murni tanpa database. "Hanya Pembimbing 1" (AC-F08.6-04) dipasang di Policy;
 * PDF bernomor (F00.8), pembukaan revisi M09, status ke Modul 1, dan notifikasi
 * (AC-F08.6-05) dijalankan orkestrator setelah tabel Modul 2 tersedia.
 */
final class AssessmentMinutesService
{
    /**
     * Tetapkan keputusan hasil sidang.
     *
     * @param  list<string>  $pendingAssessorRoles  peran penilai yang lembar nilainya belum dikirim/terkunci
     *
     * @throws RuleViolationException 409 bila keputusan sudah ditetapkan atau penilaian belum lengkap
     */
    public function decide(
        ?AssessmentDecision $existing,
        AssessmentOutcome $outcome,
        array $pendingAssessorRoles,
        int $decidedBy,
        ?DateTimeImmutable $at = null,
    ): AssessmentDecision {
        if ($existing !== null) {
            throw RuleViolationException::because([
                new Reason('decision_already_made', "Keputusan hasil sudah ditetapkan ({$existing->outcome->label()}) dan tidak dapat diubah."),
            ]);
        }

        $this->assertScoresComplete($pendingAssessorRoles);

        return new AssessmentDecision(
            outcome: $outcome,
            decidedBy: $decidedBy,
            decidedAt: $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')),
        );
    }

    /**
     * Pre-condition F08.6: penilaian seluruh penilai telah lengkap.
     *
     * @param  list<string>  $pendingAssessorRoles
     *
     * @throws RuleViolationException 409 beserta daftar penilai yang belum mengirim
     */
    public function assertScoresComplete(array $pendingAssessorRoles): void
    {
        if ($pendingAssessorRoles === []) {
            return;
        }

        $list = implode(', ', $pendingAssessorRoles);

        throw RuleViolationException::because([
            new Reason('scores_incomplete', "Penilaian belum lengkap (menunggu: {$list})."),
        ]);
    }
}
