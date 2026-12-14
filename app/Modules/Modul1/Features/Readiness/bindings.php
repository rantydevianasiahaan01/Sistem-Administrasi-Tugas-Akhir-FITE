<?php

declare(strict_types=1);
use App\Contracts\Modul1\Readiness\ReadinessService;
use App\Modules\Modul1\Features\Readiness\Services\DatabaseReadinessService;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [
        ReadinessService::class => DatabaseReadinessService::class,
    ],
    'file_access' => [],
];
