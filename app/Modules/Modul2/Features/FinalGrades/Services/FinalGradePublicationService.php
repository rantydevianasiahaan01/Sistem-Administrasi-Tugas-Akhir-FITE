<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;

/**
 * F10.4: aturan finalisasi dan publikasi nilai akhir oleh Koordinator TA.
 * Finalisasi mengunci nilai akhir (tanpa hash dan tanpa tanda tangan digital, sesuai PRD/ERD v2.1); publikasi membukanya bagi mahasiswa.
 * Kelas ini tidak menyentuh database; penyimpanan dilakukan FinalGradeWorkspace.
 */
final class FinalGradePublicationService
{
    public const STATE_DRAFT = 'draft';

    public const STATE_FINALIZED = 'finalized';

    public const STATE_PUBLISHED = 'published';

    /**
     * Pastikan nilai akhir boleh difinalisasi; seluruh syarat yang kurang disebutkan sekaligus (AC-F10.4-03).
     *
     * @param  string  $state  keadaan nilai akhir kelompok: draft, finalized, atau published
     * @param  bool  $finalStageCompleted  kelompok sudah menyelesaikan kegiatan asesmen terakhir
     * @param  list<string>  $phasesWithoutAdministration  label fase yang nilai administrasinya belum lengkap
     * @param  array<string, list<string>>  $missingComponents  label fase => nama komponen yang belum tersedia (nilai dosen belum terkunci)
     * @param  list<string>  $configurationErrors  masalah konfigurasi bobot atau skala
     * @param  bool  $hasGradablePhase  ada minimal satu fase yang direkap
     *
     * @throws RuleViolationException 409 bila sudah difinalisasi atau ada syarat yang belum terpenuhi
     */
    public function assertCanFinalize(
        string $state,
        bool $finalStageCompleted,
        string $finalStageName,
        array $phasesWithoutAdministration,
        array $missingComponents,
        array $configurationErrors,
        bool $hasGradablePhase,
    ): void {
        if ($state !== self::STATE_DRAFT) {
            throw RuleViolationException::because([new Reason('final_grade_already_finalized', 'Nilai akhir kelompok ini sudah difinalisasi.')]);
        }

        $reasons = [];

        if (! $finalStageCompleted) {
            $reasons[] = new Reason('final_stage_not_completed', "Kelompok belum menyelesaikan {$finalStageName}.");
        }

        foreach ($phasesWithoutAdministration as $phase) {
            $reasons[] = new Reason('administration_score_missing', "Nilai administrasi {$phase} belum terisi untuk semua mahasiswa.");
        }

        foreach ($missingComponents as $phase => $names) {
            $reasons[] = new Reason('grade_component_missing', "Komponen {$phase} belum tersedia: ".implode(', ', $names).'.');
        }

        foreach ($configurationErrors as $message) {
            $reasons[] = new Reason('grade_configuration_invalid', $message);
        }

        if ($reasons === [] && ! $hasGradablePhase) {
            $reasons[] = new Reason('no_gradable_phase', 'Belum ada fase yang dapat direkap; periksa komponen nilai pada Konfigurasi Prodi.');
        }

        if ($reasons !== []) {
            throw RuleViolationException::because($reasons);
        }
    }

    /**
     * Pastikan nilai akhir boleh dipublikasikan: sudah difinalisasi dan belum dipublikasikan.
     *
     * @throws RuleViolationException 409
     */
    public function assertCanPublish(string $state): void
    {
        if ($state === self::STATE_DRAFT) {
            throw RuleViolationException::because([new Reason('final_grade_not_finalized', 'Nilai akhir harus difinalisasi sebelum dipublikasikan.')]);
        }

        if ($state === self::STATE_PUBLISHED) {
            throw RuleViolationException::because([new Reason('final_grade_already_published', 'Nilai akhir kelompok ini sudah dipublikasikan.')]);
        }
    }
}
