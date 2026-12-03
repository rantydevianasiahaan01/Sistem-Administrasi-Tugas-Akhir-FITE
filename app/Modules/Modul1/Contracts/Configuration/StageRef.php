<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Contracts\Configuration;

final readonly class StageRef
{
    public function __construct(
        public int $id,
        public int $periodId,
        public string $name,
        public int $order,
        public string $phase,
        public bool $isActive,
    ) {}
}
