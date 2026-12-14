<?php

declare(strict_types=1);

use App\Modules\Modul2\Features\Graduation\Services\GraduationFileAccess;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [],
    'file_access' => [
        GraduationFileAccess::class, // artefak akhir (F11.1) serta STMS/SKL (F11.3, F11.4)
    ],
];
