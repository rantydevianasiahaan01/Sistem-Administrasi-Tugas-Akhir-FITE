<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Data;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Readiness\MemberReadiness;
use DateTimeImmutable;

/**
 * Hasil evaluasi gate otomatis kelayakan dari kontrak ReadinessService (F06.2 / UC-02).
 */
final readonly class GateCheckResult
{
    /**
     * @param  list<GateCheckItem>  $items
     * @param  list<Reason>  $missingRequirements
     * @param  list<MemberReadiness>  $members
     */
    public function __construct(
        public int $cycle,
        public bool $documentsComplete,
        public bool $similarityPassed,
        public bool $guidanceSufficient,
        public bool $passed,
        public bool $serviceAvailable,
        public array $items,
        public array $missingRequirements,
        public array $members,
        public DateTimeImmutable $checkedAt,
        public ?string $errorMessage = null,
    ) {}
}
