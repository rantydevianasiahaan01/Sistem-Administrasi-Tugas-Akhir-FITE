<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Files\FileMetadata;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Tidak menulis ke disk. Metadata disimpan di memori (per instance) dan bisa
 * diperiksa lewat stored(). Id file baru mulai 9001.
 */
final class FakeFileStorageService implements FileStorageService
{
    /** @var array<int, FileMetadata> */
    private array $files = [];

    private int $nextId = 9001;

    public function store(UploadedFile $file, FileStoreRequest $request): FileMetadata
    {
        $this->validate($file, $request->rule);

        return $this->record($file, $request->uploadedBy, $request->groupId, $request->stageId, $request->kind, 1);
    }

    public function replace(int $fileId, UploadedFile $file, int $actorId): FileMetadata
    {
        $old = $this->files[$fileId] ?? throw ResourceNotFoundException::for('File', $fileId);

        if ($old->uploadedBy !== $actorId) {
            throw NotAuthorizedException::for('mengganti file ini');
        }

        $extension = strtolower(pathinfo($old->originalName, PATHINFO_EXTENSION));
        $this->validate($file, new FileRule([$extension]));

        $this->files[$fileId] = new FileMetadata(
            $old->id, $old->originalName, $old->storedName, $old->mimeType, $old->size, $old->checksumSha256,
            $old->version, false, $old->uploadedBy, $old->groupId, $old->stageId, $old->uploadedAt,
        );

        return $this->record($file, $actorId, $old->groupId, $old->stageId, 'versi', $old->version + 1);
    }

    public function validate(UploadedFile $file, FileRule $rule): void
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, $rule->extensions, true)) {
            throw ValidationException::withMessages([
                'file' => 'Format file harus: '.implode(', ', $rule->extensions).'.',
            ]);
        }

        if ($file->getSize() > $rule->maxSizeMb * 1024 * 1024) {
            throw ValidationException::withMessages([
                'file' => "Ukuran file maksimal {$rule->maxSizeMb} MB.",
            ]);
        }
    }

    /** @return list<FileMetadata> semua file yang dicatat Fake ini (untuk tes) */
    public function stored(): array
    {
        return array_values($this->files);
    }

    private function record(UploadedFile $file, int $uploadedBy, ?int $groupId, ?int $stageId, string $kind, int $version): FileMetadata
    {
        $id = $this->nextId++;
        $extension = strtolower($file->getClientOriginalExtension());

        return $this->files[$id] = new FileMetadata(
            id: $id,
            originalName: $file->getClientOriginalName(),
            storedName: SampleData::loginOf($uploadedBy)."_{$stageId}_{$kind}_v{$version}.{$extension}",
            mimeType: (string) ($file->getMimeType() ?? 'application/octet-stream'),
            size: (int) $file->getSize(),
            checksumSha256: (string) hash_file('sha256', $file->getRealPath()),
            version: $version,
            isActive: true,
            uploadedBy: $uploadedBy,
            groupId: $groupId,
            stageId: $stageId,
            uploadedAt: new DateTimeImmutable,
        );
    }
}
