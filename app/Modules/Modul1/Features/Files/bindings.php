<?php

declare(strict_types=1);

// Fitur Files (L0): tabel files. FR-M00-05, FR-M05-05 (+ pratinjau M05-06).
// Files tidak mengenal fitur lain: hak akses datang dari FileAccessResolver yang didaftarkan
// fitur pemilik file_id ('file_access' di bindings.php masing-masing, tag modul1.file_access).
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Modules\Modul1\Features\Files\Console\PruneOrphanFiles;
use App\Modules\Modul1\Features\Files\Console\SignFileChecksums;
use App\Modules\Modul1\Features\Files\Services\DatabaseFileAccessService;
use App\Modules\Modul1\Features\Files\Services\DatabaseFileStorageService;

return [
    'bind' => [
        FileStorageService::class => DatabaseFileStorageService::class, // kontrak publik → semua fitur + Modul 2
        FileAccessService::class => DatabaseFileAccessService::class,   // kontrak publik → semua fitur + Modul 2
    ],
    'commands' => [
        PruneOrphanFiles::class,
        SignFileChecksums::class, // K-02
    ],
    'file_access' => [],
];
