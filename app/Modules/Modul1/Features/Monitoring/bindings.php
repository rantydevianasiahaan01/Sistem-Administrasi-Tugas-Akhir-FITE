<?php

declare(strict_types=1);
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Modules\Modul1\Contracts\Monitoring\GroupActivityReader;
use App\Modules\Modul1\Features\Monitoring\Services\DatabaseProgressReader;
use App\Modules\Modul1\Features\Monitoring\Services\InactivityService;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [
        ProgressReader::class => DatabaseProgressReader::class,
        GroupActivityReader::class => InactivityService::class,
    ],
    'file_access' => [],
];
