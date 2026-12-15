<?php

declare(strict_types=1);

use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Modules\Modul2\Features\Submissions\Services\DatabaseAssessmentStatusProvider;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionFileAccess;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [
        AssessmentStatusProvider::class => DatabaseAssessmentStatusProvider::class, // status tahap untuk Modul 1 (PB-B55)
    ],
    'file_access' => [
        SubmissionFileAccess::class, // berkas pengajuan seminar/sidang (F06.1, F08.1)
    ],
];
