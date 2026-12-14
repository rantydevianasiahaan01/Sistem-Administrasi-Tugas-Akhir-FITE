<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Services;

use App\Modules\Modul1\Features\Files\Models\StoredFile;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Akses disk privat berkas Modul 1 (`config('modul1.files')`). Path fisik: `<directory>/<YYYY>/<MM>/<uuid>.<ext>`. */
final class FileDisk
{
    public function filesystem(): Filesystem
    {
        return Storage::disk((string) config('modul1.files.disk', 'local'));
    }

    public function directory(): string
    {
        return trim((string) config('modul1.files.directory', 'modul1/files'), '/');
    }

    public function put(UploadedFile $file, string $name): string
    {
        $path = $this->filesystem()->putFileAs($this->directory().'/'.now()->format('Y/m'), $file, $name);
        if ($path === false) {
            throw new RuntimeException('Berkas gagal disimpan ke penyimpanan.');
        }

        return $path;
    }

    public function delete(string $path): void
    {
        $this->filesystem()->delete($path);
    }

    public function exists(StoredFile $file): bool
    {
        return $this->filesystem()->exists($file->path);
    }

    /** Checksum ulang isi berkas di disk (AS-05: checksum diverifikasi saat unduh). */
    public function intact(StoredFile $file): bool
    {
        $stream = $this->filesystem()->readStream($file->path);
        if (! is_resource($stream)) {
            return false;
        }
        $ctx = hash_init('sha256');
        hash_update_stream($ctx, $stream);
        fclose($stream);

        return hash_equals($file->checksum_sha256, hash_final($ctx));
    }
}
