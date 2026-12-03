<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Data;

/**
 * Hasil pengecekan integritas hash SHA-256 terhadap payload nilai (F08.8).
 */
final readonly class IntegrityCheckResult
{
    public function __construct(
        public IntegrityStatus $status,
        public ?string $expectedHash,
        public string $actualHash,
    ) {}

    public function isValid(): bool
    {
        return $this->status === IntegrityStatus::Valid;
    }
}
