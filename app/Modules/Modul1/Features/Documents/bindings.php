<?php

declare(strict_types=1);

use App\Contracts\Modul1\Documents\DocumentReader;
use App\Modules\Modul1\Features\Documents\Services\DatabaseDocumentReader;
use App\Modules\Modul1\Features\Documents\Services\DocumentFileAccess;

// Fitur Documents (L4): document_submissions, document_reviews, similarity_checks.
return [
    'bind' => [
        DocumentReader::class => DatabaseDocumentReader::class,
    ],
    'file_access' => [DocumentFileAccess::class],
];
