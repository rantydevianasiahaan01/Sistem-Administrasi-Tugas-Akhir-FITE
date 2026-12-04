<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileAction;
use App\Contracts\Modul1\Files\FileMetadata;
use App\Contracts\Modul1\Files\SignedFileUrl;
use App\Models\User;
use App\Modules\Modul1\Features\Files\Models\StoredFile;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\URL;

/**
 * Implementasi asli kontrak publik FileAccessService (FR-M00-05; Route API §4.4 "Hak unduh").
 *
 * Files tidak mengenal fitur lain: hak akses ditanyakan ke setiap FileAccessResolver yang
 * terdaftar lewat tag `modul1.file_access` (bindings.php fitur Modul 1 dan Modul 2), sampai
 * satu resolver mengenali file itu (jawaban bukan null).
 *  - file tidak ada / tidak dikenali resolver mana pun → 404 (keberadaan tidak dibocorkan, NFR-26)
 *  - dikenali tetapi ditolak, atau akun nonaktif        → 403
 * Signed URL berlaku `modul1.files.signed_url_minutes` (5 menit, BR-42) dan hak akses
 * diperiksa ulang saat URL dibuka (FileDownloadController).
 */
final class DatabaseFileAccessService implements FileAccessService
{
    public function __construct(private readonly Container $container) {}

    public function metadata(int $fileId, int $userId): FileMetadata
    {
        return $this->authorize($fileId, $userId, FileAction::View)->toMetadata();
    }

    public function canView(int $fileId, int $userId): bool
    {
        return $this->decide($fileId, $userId, FileAction::View) === true;
    }

    public function canDownload(int $fileId, int $userId): bool
    {
        return $this->decide($fileId, $userId, FileAction::Download) === true;
    }

    public function downloadUrl(int $fileId, int $userId): SignedFileUrl
    {
        $this->authorize($fileId, $userId, FileAction::Download);

        return $this->sign('m1.files.download', $fileId);
    }

    public function previewUrl(int $fileId, int $userId): SignedFileUrl
    {
        $this->authorize($fileId, $userId, FileAction::View);

        return $this->sign('m1.files.preview', $fileId);
    }

    /**
     * @throws ResourceNotFoundException
     * @throws NotAuthorizedException
     */
    public function authorize(int $fileId, int $userId, FileAction $action): StoredFile
    {
        $file = StoredFile::query()->find($fileId);
        $decision = $file !== null ? $this->decide($fileId, $userId, $action) : null;

        return match ($decision) {
            true => $file,
            false => throw NotAuthorizedException::for($action === FileAction::View ? 'melihat file ini' : 'mengunduh file ini'),
            null => throw ResourceNotFoundException::for('File', $fileId),
        };
    }

    /** null = tidak ada resolver yang mengenali file ini. */
    private function decide(int $fileId, int $userId, FileAction $action): ?bool
    {
        $decision = null;
        foreach ($this->container->tagged('modul1.file_access') as $resolver) {
            /** @var FileAccessResolver $resolver */
            $decision = $resolver->resolve($fileId, $userId, $action);
            if ($decision !== null) {
                break;
            }
        }
        if ($decision === null) {
            return null;
        }

        // Akun nonaktif tidak pernah boleh mengakses (Route API §18.1 langkah 2), apa pun kata resolver.
        $active = (bool) User::query()->whereKey($userId)->value('is_active');

        return $decision && $active;
    }

    private function sign(string $route, int $fileId): SignedFileUrl
    {
        $expires = now()->addMinutes((int) config('modul1.files.signed_url_minutes', 5))->toImmutable();

        return new SignedFileUrl(
            URL::temporarySignedRoute($route, $expires, ['file' => $fileId]),
            $expires->toDateTimeImmutable(),
        );
    }
}
