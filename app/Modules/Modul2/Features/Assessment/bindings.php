<?php

declare(strict_types=1);

use App\Modules\Modul2\Features\Assessment\Services\AttendanceFileAccess;
use App\Modules\Modul2\Features\Assessment\Services\FeedbackFileAccess;
use App\Modules\Modul2\Features\Assessment\Services\MinutesFileAccess;
use App\Modules\Modul2\Features\Assessment\Services\UploadDraftFileAccess;

// Implementasi kontrak yang disediakan fitur ini.
// 'bind'        => [Kontrak::class => Implementasi::class]
// 'file_access' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)
return [
    'bind' => [],
    'file_access' => [
        AttendanceFileAccess::class, // pindaian daftar hadir (F08.2)
        FeedbackFileAccess::class, // berkas lembar masukan (F08.3)
        MinutesFileAccess::class, // berkas berita acara (F08.6)
        UploadDraftFileAccess::class, // draf unggahan Ruang Ujian yang belum dikirim (temuan demo 14/16/21)
    ],
];
