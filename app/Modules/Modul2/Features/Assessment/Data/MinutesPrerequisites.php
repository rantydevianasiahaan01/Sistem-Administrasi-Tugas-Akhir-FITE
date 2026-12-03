<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Kelengkapan prasyarat sebelum Ketua Sidang dapat mengisi berita acara (AC-F08.6-01).
 */
final readonly class MinutesPrerequisites
{
    /**
     * @param  list<string>  $submittedFeedbackRoles  peran dosen yang sudah mengirim lembar feedback
     * @param  list<string>  $requiredPanelRoles  keempat peran dosen panitia
     */
    public function __construct(
        public bool $attendanceSubmitted,
        public array $submittedFeedbackRoles,
        public bool $requiresNumericScores,
        public bool $allScoresSubmitted,
        public array $requiredPanelRoles = ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'],
    ) {}
}
