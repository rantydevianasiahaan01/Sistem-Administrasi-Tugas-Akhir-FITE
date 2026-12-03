<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\ClassificationRule;
use App\Modules\Modul2\Features\Assessment\Data\MinutesEndorsementStatus;
use App\Modules\Modul2\Features\Assessment\Data\MinutesFollowUp;
use App\Modules\Modul2\Features\Assessment\Data\MinutesOutcome;
use App\Modules\Modul2\Features\Assessment\Data\MinutesPrerequisites;
use App\Modules\Modul2\Features\Assessment\Data\MinutesStatus;
use App\Modules\Modul2\Features\Assessment\Data\MinutesSubmissionResult;
use App\Modules\Modul2\Features\Assessment\Data\StudentDecisionInput;
use App\Modules\Modul2\Features\Assessment\Data\StudentDecisionResult;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * F08.6: keputusan hasil sidang dan berita acara oleh Ketua Sidang (Pembimbing 1).
 *
 * - Memeriksa prasyarat (daftar hadir, 4 lembar feedback, seluruh nilai terkirim untuk sidang) → 409 (AC-F08.6-01).
 * - Memberi saran Tidak Lulus bila nilai sementara < batas lulus (S1IF: 57) (AC-F08.6-02).
 * - Mewajibkan catatan bila ada mahasiswa Tidak Lulus → 422, dan mengunci anggota carried_over → 409 (AC-F08.6-03).
 * - Kirim ulang membentuk versi baru; konfirmasi penuh 4 dosen menentukan tindak lanjut (AC-F08.6-04, AC-F08.6-05).
 */
final class AssessmentMinutesService
{
    public const DEFAULT_MIN_PASSING_SCORE = 57.0;

    /**
     * Periksa kelengkapan prasyarat sebelum berita acara dapat diisi/dikirim (AC-F08.6-01).
     *
     * @throws RuleViolationException 409 bila ada prasyarat yang belum terpenuhi
     */
    public function assertPrerequisitesMet(MinutesPrerequisites $prerequisites): void
    {
        $reasons = [];

        if (! $prerequisites->attendanceSubmitted) {
            $reasons[] = new Reason('attendance_not_submitted', 'Daftar hadir belum dikirim.');
        }

        $missingFeedback = array_values(array_diff(
            $prerequisites->requiredPanelRoles,
            $prerequisites->submittedFeedbackRoles,
        ));

        if ($missingFeedback !== []) {
            $rolesList = implode(', ', $missingFeedback);
            $reasons[] = new Reason(
                'feedback_incomplete',
                "Lembar feedback belum lengkap (menunggu: {$rolesList}).",
            );
        }

        if ($prerequisites->requiresNumericScores && ! $prerequisites->allScoresSubmitted) {
            $reasons[] = new Reason('scores_not_submitted', 'Seluruh lembar nilai belum dikirim dan dikunci.');
        }

        if ($reasons !== []) {
            throw RuleViolationException::because($reasons);
        }
    }

    /**
     * Berikan saran kategori keputusan berdasarkan nilai sementara (AC-F08.6-02).
     * Mengembalikan null bila nilai sementara tidak ada (mis. Seminar Proposal/Seminar Hasil).
     *
     * @param  list<ClassificationRule>  $rules
     */
    public function suggestClassification(
        ?float $provisionalScore,
        array $rules,
        float $minPassingScore = self::DEFAULT_MIN_PASSING_SCORE,
    ): ?ClassificationRule {
        if ($provisionalScore === null) {
            return null;
        }

        if ($provisionalScore < $minPassingScore) {
            foreach ($rules as $rule) {
                if (! $rule->isPassed) {
                    return $rule;
                }
            }

            return null;
        }

        foreach ($rules as $rule) {
            if ($rule->isPassed) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * Kirim (atau kirim ulang sebagai versi baru) berita acara beserta keputusan per mahasiswa.
     *
     * @param  list<StudentDecisionInput>  $decisions
     * @param  list<ClassificationRule>  $classificationRules
     *
     * @throws ValidationException 422 bila catatan kosong padahal ada keputusan Tidak Lulus atau kategori tidak dikenal
     * @throws RuleViolationException 409 bila berita acara sudah terkonfirmasi, prasyarat belum lengkap, atau hasil carried_over diubah
     */
    public function submit(
        MinutesStatus $currentStatus,
        int $currentVersion,
        MinutesPrerequisites $prerequisites,
        array $decisions,
        array $classificationRules,
        ?string $notes,
        int $decidedBy,
        float $minPassingScore = self::DEFAULT_MIN_PASSING_SCORE,
        ?DateTimeImmutable $at = null,
    ): MinutesSubmissionResult {
        if ($currentStatus === MinutesStatus::Confirmed) {
            throw RuleViolationException::because([
                new Reason('minutes_already_confirmed', 'Berita acara yang sudah terkonfirmasi tidak dapat diubah.'),
            ]);
        }

        $this->assertPrerequisitesMet($prerequisites);

        if ($decisions === []) {
            throw RuleViolationException::because([
                new Reason('empty_decisions', 'Keputusan hasil per mahasiswa tidak boleh kosong.'),
            ]);
        }

        $rulesById = [];
        foreach ($classificationRules as $rule) {
            $rulesById[$rule->classificationId] = $rule;
        }

        $seenStudents = [];
        $results = [];
        $hasFailed = false;
        $hasRevision = false;

        foreach ($decisions as $decision) {
            if (isset($seenStudents[$decision->studentId])) {
                throw RuleViolationException::because([
                    new Reason('duplicate_student_decision', "Keputusan untuk mahasiswa {$decision->studentId} terduplikasi."),
                ]);
            }
            $seenStudents[$decision->studentId] = true;

            if ($decision->carriedOver) {
                if ($decision->carriedFromResultId === null) {
                    throw RuleViolationException::because([
                        new Reason('invalid_carried_over_result', "Hasil bawaan mahasiswa {$decision->studentId} harus merujuk hasil sesi sebelumnya."),
                    ]);
                }

                if ($decision->lockedClassificationId !== null && $decision->resultClassificationId !== $decision->lockedClassificationId) {
                    throw RuleViolationException::because([
                        new Reason('carried_over_result_locked', "Keputusan mahasiswa {$decision->studentId} yang sudah lulus pada sesi sebelumnya tidak dapat diubah."),
                    ]);
                }
            }

            $rule = $rulesById[$decision->resultClassificationId] ?? null;
            if ($rule === null) {
                throw ValidationException::withMessages([
                    "decisions.{$decision->studentId}" => 'Kategori keputusan tidak ditemukan pada konfigurasi kelompok.',
                ]);
            }

            if (! $rule->isPassed) {
                $hasFailed = true;
            } elseif ($rule->requiresRevision) {
                $hasRevision = true;
            }

            $suggested = $this->suggestClassification($decision->provisionalScore, $classificationRules, $minPassingScore);

            $results[] = new StudentDecisionResult(
                studentId: $decision->studentId,
                provisionalScore: $decision->provisionalScore,
                suggestedClassificationId: $suggested?->classificationId,
                resultClassificationId: $decision->resultClassificationId,
                isPassed: $rule->isPassed,
                requiresRevision: $rule->requiresRevision,
                carriedOver: $decision->carriedOver,
                carriedFromResultId: $decision->carriedFromResultId,
            );
        }

        $trimmedNotes = $notes !== null ? trim($notes) : '';
        if ($hasFailed && $trimmedNotes === '') {
            throw ValidationException::withMessages([
                'notes' => 'Catatan atau perbaikan wajib diisi bila ada mahasiswa dengan keputusan Tidak Lulus.',
            ]);
        }

        $outcome = $hasFailed ? MinutesOutcome::Failed : MinutesOutcome::Passed;
        $followUp = match (true) {
            $hasFailed => MinutesFollowUp::CloseSessionFailed,
            $hasRevision => MinutesFollowUp::OpenRevisions,
            default => MinutesFollowUp::CompleteStage,
        };

        $nextVersion = $currentStatus === MinutesStatus::Draft && $currentVersion === 0
            ? 1
            : $currentVersion + 1;

        $pendingEndorsements = array_values(array_diff(
            $prerequisites->requiredPanelRoles,
            ['supervisor_1'],
        ));

        $timestamp = $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $historyEntry = [
            'at' => $timestamp->format(DateTimeImmutable::ATOM),
            'by' => $decidedBy,
            'acting_as' => null,
            'grant_id' => null,
            'action' => $nextVersion === 1 ? 'submit' : 'resubmit',
            'note' => $trimmedNotes === '' ? null : $trimmedNotes,
            'from' => $currentStatus->value,
            'to' => MinutesStatus::Submitted->value,
        ];

        return new MinutesSubmissionResult(
            version: $nextVersion,
            status: MinutesStatus::Submitted,
            outcome: $outcome,
            followUp: $followUp,
            notes: $trimmedNotes === '' ? null : $trimmedNotes,
            results: $results,
            pendingEndorsementRoles: $pendingEndorsements,
            decidedAt: $timestamp,
            decidedBy: $decidedBy,
            historyEntry: $historyEntry,
        );
    }

    /**
     * Evaluasi status konfirmasi keempat dosen panitia atas berita acara (AC-F08.6-04, AC-F08.6-05).
     *
     * @param  list<string>  $confirmedRoles
     * @param  list<string>  $requiredRoles
     *
     * @throws RuleViolationException 409 bila berita acara masih berstatus draf
     */
    public function evaluateEndorsements(
        MinutesStatus $currentStatus,
        MinutesFollowUp $plannedFollowUp,
        array $confirmedRoles,
        array $requiredRoles = ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'],
    ): MinutesEndorsementStatus {
        if ($currentStatus === MinutesStatus::Draft) {
            throw RuleViolationException::because([
                new Reason('minutes_not_submitted', 'Berita acara harus dikirim terlebih dahulu sebelum dikonfirmasi.'),
            ]);
        }

        $confirmed = array_values(array_unique(array_intersect($requiredRoles, $confirmedRoles)));
        $pending = array_values(array_diff($requiredRoles, $confirmed));
        $isFullyConfirmed = $pending === [];

        return new MinutesEndorsementStatus(
            status: $isFullyConfirmed ? MinutesStatus::Confirmed : MinutesStatus::Submitted,
            confirmedRoles: $confirmed,
            pendingRoles: $pending,
            isFullyConfirmed: $isFullyConfirmed,
            followUp: $isFullyConfirmed ? $plannedFollowUp : null,
        );
    }
}
