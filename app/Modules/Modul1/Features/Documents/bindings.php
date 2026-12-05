<?php

declare(strict_types=1);
use App\Contracts\Modul1\Documents\DocumentReader;
use App\Modules\Modul1\Features\Documents\Services\DatabaseDocumentReader;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [
        DocumentReader::class => DatabaseDocumentReader::class,
    ],
    'file_access' => [],
];
