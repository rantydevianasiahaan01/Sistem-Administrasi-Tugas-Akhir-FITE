<?php

declare(strict_types=1);

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [
        \App\Shared\Navigation\MenuBadgeSource::class => \App\Modules\Modul1\Features\Dashboard\Services\MenuBadgeCounter::class,
    ],
    'file_access' => [],
];
