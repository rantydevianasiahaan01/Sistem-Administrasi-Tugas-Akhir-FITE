<?php

declare(strict_types=1);

// Fitur Documents (L4): document_submissions, document_reviews, similarity_checks.
// FR-M05-01 (pengumpulan), FR-M05-03 (review pembimbing), FR-M05-04 (Turnitin/GenAI + validasi).
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Modules\Modul1\Contracts\Documents\CoordinatorDocumentQueue;
use App\Modules\Modul1\Features\Documents\Services\DatabaseCoordinatorDocumentQueue;
use App\Modules\Modul1\Features\Documents\Services\DatabaseDocumentReader;
use App\Modules\Modul1\Features\Documents\Services\DocumentFileAccess;

return [
    'bind' => [
        DocumentReader::class => DatabaseDocumentReader::class, // kontrak publik → Readiness, Modul 2
        CoordinatorDocumentQueue::class => DatabaseCoordinatorDocumentQueue::class, // internal → Monitoring, Dashboard
    ],
    'file_access' => [
        DocumentFileAccess::class, // berkas dokumen + bukti Turnitin/GenAI
    ],
];
