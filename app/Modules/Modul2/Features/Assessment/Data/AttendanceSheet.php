<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Satu versi pindaian daftar hadir yang diunggah Ketua Sidang (baris attendance_sheets, F08.2 v2.1).
 */
final readonly class AttendanceSheet
{
    public function __construct(
        public int $version,
        public int $fileId,
        public int $uploadedBy,
        public DateTimeImmutable $uploadedAt,
    ) {}
}
