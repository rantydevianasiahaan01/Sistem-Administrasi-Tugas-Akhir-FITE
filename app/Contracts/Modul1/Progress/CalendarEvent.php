<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Progress;

use DateTimeImmutable;

final readonly class CalendarEvent
{
    /**
     * @param  string  $type  'guidance' | 'timeline'
     * @param  array<string,scalar|null>  $routeParams
     */
    public function __construct(
        public string $type,
        public string $title,
        public DateTimeImmutable $startsAt,
        public ?DateTimeImmutable $endsAt,
        public ?int $groupId,
        public string $routeName,
        public array $routeParams = [],
    ) {}
}
