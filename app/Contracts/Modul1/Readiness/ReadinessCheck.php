<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Readiness;

final readonly class ReadinessCheck
{
    /** @param list<int> $evidenceFileIds bukti yang mendukung syarat ini */
    public function __construct(
        public string $code,
        public string $label,
        public bool $passed,
        public ?string $detail,
        public array $evidenceFileIds = [],
    ) {}
}
