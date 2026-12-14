<?php

declare(strict_types=1);

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
use App\Modules\Modul1\Contracts\Auth\SessionTerminator;
use App\Modules\Modul1\Features\Auth\Services\DatabaseSessionTerminator;

return [
    'bind' => [
        SessionTerminator::class => DatabaseSessionTerminator::class, // internal → UserManagement (T4-31)
    ],
    'file_access' => [],
];
