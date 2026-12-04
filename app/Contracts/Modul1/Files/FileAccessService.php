<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Files;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;

interface FileAccessService
{
    /**
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function metadata(int $fileId, int $userId): FileMetadata;

    public function canView(int $fileId, int $userId): bool;

    public function canDownload(int $fileId, int $userId): bool;

    /**
     * URL bertanda tangan, berlaku 5 menit (BR-42).
     *
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function downloadUrl(int $fileId, int $userId): SignedFileUrl;

    /** @throws ResourceNotFoundException @throws NotAuthorizedException */
    public function previewUrl(int $fileId, int $userId): SignedFileUrl;
}
