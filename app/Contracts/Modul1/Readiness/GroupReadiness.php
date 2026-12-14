<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Readiness;

use App\Contracts\Modul1\Common\Reason;
use DateTimeImmutable;

final readonly class GroupReadiness
{
    /**
     * @param  list<MemberReadiness>  $members
     * @param  list<Reason>  $reasons  syarat yang gagal, siap dipakai sebagai `reasons[]` HTTP 409
     */
    public function __construct(
        public int $groupId,
        public int $stageId,
        public bool $ready,
        public array $members,
        public array $reasons,
        public DateTimeImmutable $evaluatedAt,
    ) {}
}
