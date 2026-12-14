<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

use DateTimeImmutable;

/**
 * Konfirmasi satu dosen atas satu versi berita acara (baris minutes_confirmations, F08.6 v2.1).
 */
final readonly class MinutesConfirmation
{
    public function __construct(
        public int $version,
        public int $lecturerId,
        public MinutesConfirmerRole $lecturerRole,
        public DateTimeImmutable $confirmedAt,
    ) {}
}
