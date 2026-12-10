<?php

declare(strict_types=1);

use App\Modules\Modul2\Features\Revisions\Console\CheckRevisionDeadlines;
use App\Modules\Modul2\Features\Revisions\Services\RevisionFileAccess;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [],
    'file_access' => [
        RevisionFileAccess::class, // berkas revisi kiriman mahasiswa (F09.2), dibuka dosen di tab Revisi Ruang Ujian
    ],
    'commands' => [
        CheckRevisionDeadlines::class, // pengingat dan eskalasi tenggat revisi (F09.4)
    ],
];
