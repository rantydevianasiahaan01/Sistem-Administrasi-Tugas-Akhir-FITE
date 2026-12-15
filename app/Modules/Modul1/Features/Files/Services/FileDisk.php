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

    /**
     * Checksum ulang isi berkas di disk (AS-05: checksum diverifikasi saat unduh). SHA-256 mendeteksi kerusakan;
     * bila kunci HMAC diatur, HMAC-SHA256 (K-02) mendeteksi pemalsuan berkas + checksum oleh pihak tanpa kunci.
     */
    public function intact(StoredFile $file): bool
    {
        $stream = $this->filesystem()->readStream($file->path);
        if (! is_resource($stream)) {
            return false;
        }
        $key = $this->hmacKey();
        $sha = hash_init('sha256');
        $mac = $key !== null ? hash_init('sha256', HASH_HMAC, $key) : null;
        while (! feof($stream)) {
            $chunk = (string) fread($stream, 1 << 20);
            hash_update($sha, $chunk);
            if ($mac !== null) {
                hash_update($mac, $chunk);
            }
        }
        fclose($stream);

        if (! hash_equals($file->checksum_sha256, hash_final($sha))) {
            return false;
        }
        if ($mac === null) {
            return true;
        }
        if ($file->checksum_hmac === null) {
            return ! (bool) config('modul1.files.require_hmac', false); // berkas lama sebelum files:sign-checksums
        }

        return hash_equals($file->checksum_hmac, hash_final($mac));
    }

    /** HMAC-SHA256 isi berkas lokal (K-02), atau null bila MODUL1_FILE_HMAC_KEY belum diatur. */
    public function hmacOfPath(string $localPath): ?string
    {
        $key = $this->hmacKey();

        return $key === null ? null : (string) hash_hmac_file('sha256', $localPath, $key);
    }

    /** HMAC-SHA256 isi berkas yang sudah tersimpan di disk (untuk files:sign-checksums). */
    public function hmacOfStored(StoredFile $file): ?string
    {
        $key = $this->hmacKey();
        $stream = $key === null ? null : $this->filesystem()->readStream($file->path);
        if (! is_resource($stream)) {
            return null;
        }
        $ctx = hash_init('sha256', HASH_HMAC, (string) $key);
        hash_update_stream($ctx, $stream);
        fclose($stream);

        return hash_final($ctx);
    }

    private function hmacKey(): ?string
    {
        $key = (string) config('modul1.files.hmac_key', '');

        return $key === '' ? null : $key;
    }
}
