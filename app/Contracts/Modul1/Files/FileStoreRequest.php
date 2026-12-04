<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Files;

final readonly class FileStoreRequest
{
    /**
     * @param  string  $kind  label jenis untuk nama berkas, mis. 'spm_siap_maju', 'revisi'
     */
    public function __construct(
        public int $uploadedBy,
        public string $kind,
        public FileRule $rule,
        public ?int $groupId = null,
        public ?int $stageId = null,
        public ?int $ownerUserId = null,
    ) {}
}
