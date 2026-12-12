<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * F08.3 (v2.1): lembar masukan per kelompok + file feedback berversi (PDF/DOCX maks 10 MB).
 *
 * Setiap dosen (pembimbing atau penguji) dapat menyimpan draf atau mengirim lembar masukan.
 * Unggah ulang oleh dosen yang sama membentuk versi baru; versi terbaru yang dikirim
 * menjadi sumber daftar revisi wajib (F09.1) dan tanggapan revisi mahasiswa (F09.2).
 */
final class FeedbackSheetService
{
    /** @var list<string> */
    private const ALLOWED_ROLES = ['supervisor_1', 'supervisor_2', 'examiner_1', 'examiner_2'];

    /**
     * Simpan draf lembar masukan (isi dan file boleh kosong selama draf).
     *
     * @throws RuleViolationException 409 bila peran dosen tidak valid
     */
    public function saveDraft(
        ?FeedbackSheet $latest,
        int $lecturerId,
        string $lecturerRole,
        ?string $content,
        ?int $feedbackFileId,
    ): FeedbackSheet {
        $this->assertValidRole($lecturerRole);

        $normalizedContent = $content !== null && trim($content) !== '' ? trim($content) : null;
        $version = match (true) {
            $latest === null => 1,
            $latest->status === FeedbackSheetStatus::Draft => $latest->version,
            default => $latest->version + 1,
        };

        return new FeedbackSheet(
            lecturerId: $lecturerId,
            lecturerRole: $lecturerRole,
            content: $normalizedContent,
            feedbackFileId: $feedbackFileId,
            version: $version,
            status: FeedbackSheetStatus::Draft,
            submittedAt: null,
        );
    }

    /**
     * Kirim lembar masukan versi baru (atau finalisasi draf berjalan).
     *
     * @throws RuleViolationException 409 bila peran dosen tidak valid
     * @throws ValidationException 422 bila isi dan file feedback keduanya kosong
     */
    public function submit(
        ?FeedbackSheet $latest,
        int $lecturerId,
        string $lecturerRole,
        ?string $content,
        ?int $feedbackFileId,
        ?DateTimeImmutable $at = null,
    ): FeedbackSheet {
        $this->assertValidRole($lecturerRole);

        $normalizedContent = $content !== null && trim($content) !== '' ? trim($content) : null;

        if ($normalizedContent === null && $feedbackFileId === null) {
            throw ValidationException::withMessages([
                'content' => ['Isi masukan atau berkas feedback wajib diisi sebelum dikirim.'],
            ]);
        }

        $version = match (true) {
            $latest === null => 1,
            $latest->status === FeedbackSheetStatus::Draft => $latest->version,
            default => $latest->version + 1,
        };

        return new FeedbackSheet(
            lecturerId: $lecturerId,
            lecturerRole: $lecturerRole,
            content: $normalizedContent,
            feedbackFileId: $feedbackFileId,
            version: $version,
            status: FeedbackSheetStatus::Submitted,
            submittedAt: $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')),
        );
    }

    /**
     * Ambil versi terkirim (submitted) terbaru untuk setiap dosen.
     *
     * @param  list<FeedbackSheet>  $sheets
     * @return array<int, FeedbackSheet> peta lecturerId => FeedbackSheet versi terbaru
     */
    public function latestSubmittedPerLecturer(array $sheets): array
    {
        $latestByLecturer = [];

        foreach ($sheets as $sheet) {
            if ($sheet->status !== FeedbackSheetStatus::Submitted) {
                continue;
            }

            if (
                ! isset($latestByLecturer[$sheet->lecturerId])
                || $sheet->version > $latestByLecturer[$sheet->lecturerId]->version
            ) {
                $latestByLecturer[$sheet->lecturerId] = $sheet;
            }
        }

        return $latestByLecturer;
    }

    private function assertValidRole(string $lecturerRole): void
    {
        if (! in_array($lecturerRole, self::ALLOWED_ROLES, true)) {
            throw RuleViolationException::because([
                new Reason('invalid_lecturer_role', "Peran dosen '{$lecturerRole}' tidak dikenal untuk lembar masukan."),
            ]);
        }
    }
}
