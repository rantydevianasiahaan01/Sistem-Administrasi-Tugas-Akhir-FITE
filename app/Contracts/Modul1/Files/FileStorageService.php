<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Files;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

interface FileStorageService
{
    /** @throws ValidationException kolom `file` */
    public function store(UploadedFile $file, FileStoreRequest $request): FileMetadata;

    /**
     * Versi baru dari file yang sama; versi lama menjadi tidak aktif.
     *
     * @throws ValidationException
     * @throws NotAuthorizedException
     * @throws ResourceNotFoundException
     */
    public function replace(int $fileId, UploadedFile $file, int $actorId): FileMetadata;

    /** @throws ValidationException */
    public function validate(UploadedFile $file, FileRule $rule): void;
}
