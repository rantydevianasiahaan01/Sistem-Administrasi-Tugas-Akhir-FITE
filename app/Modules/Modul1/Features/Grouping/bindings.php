<?php

declare(strict_types=1);

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
use App\Modules\Modul1\Contracts\Grouping\GroupConfigSource;
use App\Modules\Modul1\Features\Grouping\Services\GroupConfigSourceService;

return [
    'bind' => [
        GroupConfigSource::class => GroupConfigSourceService::class, // internal → Configuration, Timeline
    ],
    'file_access' => [],
];
