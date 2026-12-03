<?php

declare(strict_types=1);

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\MasterData\Services\DatabasePeriodReader;

return [
    'bind' => [
        PeriodReader::class => DatabasePeriodReader::class, // kontrak publik
    ],
    'file_access' => [],
];
