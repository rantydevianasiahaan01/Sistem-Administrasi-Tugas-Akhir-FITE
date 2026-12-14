<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Data;

/** Satu nilai administrasi tervalidasi untuk satu mahasiswa (F10.1). */
final readonly class AdministrationScoreEntry
{
    public function __construct(
        public int $studentId,
        public float $score,
        public ?string $note,
    ) {}
}
