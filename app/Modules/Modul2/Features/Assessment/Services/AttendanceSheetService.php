<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\AttendanceSheet;
use DateTimeImmutable;
use DateTimeZone;

/**
 * F08.2 (v2.1): daftar hadir berversi berbasis unggahan pindaian (PDF/JPG/PNG maks 10 MB).
 *
 * Pembimbing 1 (Ketua Sidang) mengunggah pindaian daftar hadir yang diisi dari templat.
 * Unggah ulang diperbolehkan selama sidang belum ditutup dan membentuk versi baru.
 * Dosen kelompok melihat versi terbaru.
 */
final class AttendanceSheetService
{
    /**
     * Unggah pindaian daftar hadir versi baru.
     *
     * @throws RuleViolationException 409 bila sidang sudah ditutup
     */
    public function upload(
        ?AttendanceSheet $latest,
        int $fileId,
        int $uploadedBy,
        bool $isSessionClosed,
        ?DateTimeImmutable $at = null,
    ): AttendanceSheet {
        if ($isSessionClosed) {
            throw RuleViolationException::because([
                new Reason('session_closed', 'Daftar hadir tidak dapat diunggah karena sidang sudah ditutup.'),
            ]);
        }

        $nextVersion = $latest === null ? 1 : $latest->version + 1;

        return new AttendanceSheet(
            version: $nextVersion,
            fileId: $fileId,
            uploadedBy: $uploadedBy,
            uploadedAt: $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')),
        );
    }

    /**
     * Ambil versi terbaru daftar hadir untuk ditampilkan ke dosen kelompok.
     *
     * @param  list<AttendanceSheet>  $sheets
     */
    public function latest(array $sheets): ?AttendanceSheet
    {
        if ($sheets === []) {
            return null;
        }

        usort(
            $sheets,
            static fn (AttendanceSheet $a, AttendanceSheet $b): int => $b->version <=> $a->version,
        );

        return $sheets[0];
    }
}
