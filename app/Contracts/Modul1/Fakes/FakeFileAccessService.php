<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileMetadata;
use App\Contracts\Modul1\Files\SignedFileUrl;
use DateInterval;
use DateTimeImmutable;

/**
 * Mengenali file contoh SampleData (dokumen 5xx, bukti similarity 8xx/9xx).
 * Hak akses: siapa pun yang punya peran pada kelompok pemilik file
 * (anggota, pembimbing/penguji yang sudah dipublikasikan, Koordinator, BAAF).
 * URL palsu berlaku 5 menit (BR-42) dan tidak bisa dibuka.
 */
final class FakeFileAccessService implements FileAccessService
{
    public function metadata(int $fileId, int $userId): FileMetadata
    {
        $groupId = $this->authorize($fileId, $userId);
        $g = SampleData::group($groupId);
        $docId = $fileId % 10;

        return new FileMetadata(
            id: $fileId,
            originalName: "dokumen_{$fileId}.pdf",
            storedName: "{$g['code']}_dok{$docId}_v1.pdf",
            mimeType: 'application/pdf',
            size: 524288,
            checksumSha256: hash('sha256', "sample-file-$fileId"),
            version: 1,
            isActive: true,
            uploadedBy: $g['members'][0],
            groupId: $groupId,
            stageId: $docId <= 2 ? SampleData::STAGE_SEMPRO : SampleData::STAGE_SIDANG,
            uploadedAt: new DateTimeImmutable('2026-11-25 10:00:00'),
        );
    }

    public function canView(int $fileId, int $userId): bool
    {
        $groupId = SampleData::groupOfFile($fileId);

        return $groupId !== null && SampleData::rolesIn($groupId, $userId) !== [];
    }

    public function canDownload(int $fileId, int $userId): bool
    {
        return $this->canView($fileId, $userId);
    }

    public function downloadUrl(int $fileId, int $userId): SignedFileUrl
    {
        $this->authorize($fileId, $userId);

        return $this->signed("download/$fileId");
    }

    public function previewUrl(int $fileId, int $userId): SignedFileUrl
    {
        $this->authorize($fileId, $userId);

        return $this->signed("preview/$fileId");
    }

    private function authorize(int $fileId, int $userId): int
    {
        $groupId = SampleData::groupOfFile($fileId)
            ?? throw ResourceNotFoundException::for('File', $fileId);

        if (SampleData::rolesIn($groupId, $userId) === []) {
            throw NotAuthorizedException::for('mengakses file ini');
        }

        return $groupId;
    }

    private function signed(string $path): SignedFileUrl
    {
        $expires = (new DateTimeImmutable)->add(new DateInterval('PT5M'));

        return new SignedFileUrl(
            "https://fake.modul1.test/files/$path?expires=".$expires->getTimestamp().'&signature=fake',
            $expires,
        );
    }
}
