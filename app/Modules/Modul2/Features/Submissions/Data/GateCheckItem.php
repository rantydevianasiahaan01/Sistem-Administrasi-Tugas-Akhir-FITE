<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

/**
 * Satu butir syarat dalam pemeriksaan gate otomatis kelayakan (F06.2).
 */
final readonly class GateCheckItem
{
    public function __construct(
        public string $code,
        public string $label,
        public bool $passed,
        public string $detail,
    ) {}
}
