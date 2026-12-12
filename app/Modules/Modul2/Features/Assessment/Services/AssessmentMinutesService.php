<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentDecision;
use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use App\Modules\Modul2\Features\Assessment\Data\MinutesConfirmation;
use App\Modules\Modul2\Features\Assessment\Data\MinutesConfirmationOutcome;
use App\Modules\Modul2\Features\Assessment\Data\MinutesConfirmerRole;
use App\Modules\Modul2\Features\Assessment\Data\MinutesSubmission;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * F08.6 (v2.1): berita acara berversi dan konfirmasi dosen.
 *
 * Alur v2.1:
 * 1. Ketua Sidang (Pembimbing 1) mengunggah PDF berita acara, mengisi nomor manual, dan memilih
 *    1 dari 3 keputusan (AssessmentOutcome). Unggah ulang hanya sebelum konfirmasi lengkap dan
 *    membentuk versi baru sehingga konfirmasi versi lama tidak berlaku lagi.
 * 2. Pembimbing 2, Penguji 1, dan Penguji 2 mengonfirmasi versi terbaru (tanpa tombol tolak).
 * 3. Setelah seluruh dosen wajib mengonfirmasi, AssessmentDecision terbentuk; efek lanjutan
 *    (buka revisi M09, status ke Modul 1, notifikasi) baru dijalankan setelah tahap ini.
 */
final class AssessmentMinutesService
{
    /**
     * Unggah berita acara versi baru oleh Ketua Sidang (Pembimbing 1).
     *
     * @param  list<string>  $pendingAssessorRoles  peran penilai yang lembar nilainya belum terkunci
     *
     * @throws RuleViolationException 409 bila keputusan sudah final atau penilaian belum lengkap
     * @throws ValidationException 422 bila nomor berita acara kosong
     */
    public function submit(
        ?AssessmentDecision $existingDecision,
        ?MinutesSubmission $latestSubmission,
        string $minutesNumber,
        AssessmentOutcome $outcome,
        int $fileId,
        array $pendingAssessorRoles,
        int $submittedBy,
        ?DateTimeImmutable $at = null,
    ): MinutesSubmission {
        if ($existingDecision !== null) {
            throw RuleViolationException::because([
                new Reason('decision_already_finalized', "Berita acara sudah dikonfirmasi lengkap ({$existingDecision->outcome->label()}) dan tidak dapat diunggah ulang."),
            ]);
        }

        $this->assertScoresComplete($pendingAssessorRoles);

        $normalizedNumber = trim($minutesNumber);
        if ($normalizedNumber === '') {
            throw ValidationException::withMessages([
                'minutes_number' => ['Nomor berita acara wajib diisi.'],
            ]);
        }

        $nextVersion = $latestSubmission === null ? 1 : $latestSubmission->version + 1;

        return new MinutesSubmission(
            version: $nextVersion,
            minutesNumber: $normalizedNumber,
            outcome: $outcome,
            fileId: $fileId,
            submittedBy: $submittedBy,
            submittedAt: $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')),
        );
    }

    /**
     * Konfirmasi versi terbaru berita acara oleh Pembimbing 2, Penguji 1, atau Penguji 2.
     *
     * @param  list<MinutesConfirmation>  $existingConfirmations  konfirmasi yang sudah ada pada versi $submission
     * @param  list<MinutesConfirmerRole>|null  $requiredRoles  peran dosen yang wajib mengonfirmasi (bawaan: 3 peran)
     *
     * @throws RuleViolationException 409 bila sudah final, peran tidak wajib, atau dosen/peran sudah mengonfirmasi
     */
    public function confirm(
        ?AssessmentDecision $existingDecision,
        MinutesSubmission $submission,
        array $existingConfirmations,
        int $lecturerId,
        MinutesConfirmerRole $lecturerRole,
        ?array $requiredRoles = null,
        ?DateTimeImmutable $at = null,
    ): MinutesConfirmationOutcome {
        if ($existingDecision !== null) {
            throw RuleViolationException::because([
                new Reason('decision_already_finalized', 'Berita acara sudah dikonfirmasi lengkap.'),
            ]);
        }

        $required = $requiredRoles ?? MinutesConfirmerRole::cases();

        if (! in_array($lecturerRole, $required, true)) {
            throw RuleViolationException::because([
                new Reason('confirmer_role_not_required', "Peran {$lecturerRole->label()} tidak termasuk daftar pengonfirmasi jadwal ini."),
            ]);
        }

        $activeConfirmations = array_values(array_filter(
            $existingConfirmations,
            static fn (MinutesConfirmation $c): bool => $c->version === $submission->version,
        ));

        foreach ($activeConfirmations as $item) {
            if ($item->lecturerId === $lecturerId || $item->lecturerRole === $lecturerRole) {
                throw RuleViolationException::because([
                    new Reason('already_confirmed', "{$lecturerRole->label()} sudah mengonfirmasi berita acara versi {$submission->version}."),
                ]);
            }
        }

        $confirmedAt = $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));

        $confirmation = new MinutesConfirmation(
            version: $submission->version,
            lecturerId: $lecturerId,
            lecturerRole: $lecturerRole,
            confirmedAt: $confirmedAt,
        );

        $confirmedRoles = array_map(
            static fn (MinutesConfirmation $c): MinutesConfirmerRole => $c->lecturerRole,
            [...$activeConfirmations, $confirmation],
        );

        $pendingRoles = array_values(array_filter(
            $required,
            static fn (MinutesConfirmerRole $role): bool => ! in_array($role, $confirmedRoles, true),
        ));

        $decision = $pendingRoles === []
            ? new AssessmentDecision(
                minutesVersion: $submission->version,
                minutesNumber: $submission->minutesNumber,
                outcome: $submission->outcome,
                decidedBy: $submission->submittedBy,
                decidedAt: $confirmedAt,
            )
            : null;

        return new MinutesConfirmationOutcome(
            confirmation: $confirmation,
            pendingRoles: $pendingRoles,
            decision: $decision,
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
