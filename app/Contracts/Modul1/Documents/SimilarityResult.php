<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Documents;

final readonly class SimilarityResult
{
    /** @param string $validation 'pending' | 'pass' | 'fail' (divalidasi Koordinator TA) */
    public function __construct(
        public ?float $turnitinPercent,
        public ?float $genaiPercent,
        public bool $exceedsLimit,
        public string $validation,
        public ?int $turnitinProofFileId,
        public ?int $genaiProofFileId,
    ) {}
}
