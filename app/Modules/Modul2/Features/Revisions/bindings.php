<?php

declare(strict_types=1);

use App\Modules\Modul2\Features\Revisions\Console\CheckRevisionDeadlines;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [],
    'file_access' => [],
    'commands' => [
        CheckRevisionDeadlines::class, // pengingat dan eskalasi tenggat revisi (F09.4)
    ],
];
