<?php

declare(strict_types=1);
use App\Modules\Modul1\Features\Dashboard\Services\MenuBadgeCounter;
use App\Shared\Navigation\MenuBadgeSource;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [
        MenuBadgeSource::class => MenuBadgeCounter::class,
    ],
    'file_access' => [],
];
