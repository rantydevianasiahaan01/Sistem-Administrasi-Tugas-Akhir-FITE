<?php

declare(strict_types=1);

use App\Modules\Modul2\Features\Submissions\Services\SubmissionFileAccess;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [],
    'file_access' => [
        SubmissionFileAccess::class, // berkas pengajuan seminar/sidang (F06.1, F08.1)
    ],
];
