<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Tiga kategori keputusan hasil sidang (ERD Modul 2 v2.0 assessment_results.outcome; PRD §6.2).
 */
enum AssessmentOutcome: string
{
    case PassedWithoutRevision = 'passed_without_revision';
    case PassedWithRevision = 'passed_with_revision';
    case FailedRetake = 'failed_retake';

    public function label(): string
    {
        return match ($this) {
            self::PassedWithoutRevision => 'Lulus Tanpa Perbaikan',
            self::PassedWithRevision => 'Lulus Dengan Perbaikan',
            self::FailedRetake => 'Tidak Lulus Dengan Seminar Ulang',
        };
    }

    public function isPassed(): bool
    {
        return $this !== self::FailedRetake;
    }

    /** Tahap revisi M09 dibuka (AC-F08.6-02). */
    public function opensRevision(): bool
    {
        return $this === self::PassedWithRevision;
    }

    /** Mahasiswa diarahkan mengajukan ulang kegiatan yang sama lewat F06.1 (AC-F08.6-03). */
    public function requiresResubmission(): bool
    {
        return $this === self::FailedRetake;
    }
}
