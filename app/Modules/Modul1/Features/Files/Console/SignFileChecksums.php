<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Console;

use App\Modules\Modul1\Features\Files\Models\StoredFile;
use App\Modules\Modul1\Features\Files\Services\FileDisk;
use Illuminate\Console\Command;

/**
 * K-02 (docs/ANALISIS-KRIPTOGRAFI.md): mengisi checksum_hmac berkas lama dengan MODUL1_FILE_HMAC_KEY.
 * Hanya berkas yang SHA-256-nya masih cocok yang ditandatangani (berkas rusak dilaporkan, tidak diberi HMAC).
 * --all: hitung ulang semua HMAC, dipakai setelah kunci HMAC diganti. Aman dijalankan berulang.
 */
final class SignFileChecksums extends Command
{
    protected $signature = 'files:sign-checksums {--all : Hitung ulang semua HMAC (setelah rotasi kunci)} {--dry-run : Hanya hitung}';

    protected $description = 'Isi HMAC-SHA256 berkas yang belum punya (kunci MODUL1_FILE_HMAC_KEY)';

    public function handle(FileDisk $disk): int
    {
        if ((string) config('modul1.files.hmac_key', '') === '') {
            $this->error('MODUL1_FILE_HMAC_KEY belum diatur.');

            return self::FAILURE;
        }
        $signed = 0;
        $broken = 0;
        StoredFile::query()->when(! $this->option('all'), fn ($q) => $q->whereNull('checksum_hmac'))
            ->orderBy('id')->chunkById(200, function ($files) use ($disk, &$signed, &$broken): void {
                foreach ($files as $file) {
                    /** @var StoredFile $file */
                    $sha = $this->sha256($disk, $file);
                    if ($sha === null || ! hash_equals($file->checksum_sha256, $sha)) {
                        $broken++;
                        $this->warn("Berkas id={$file->id} hilang atau tidak cocok dengan checksum_sha256; tidak ditandatangani.");

                        continue;
                    }
                    $signed++;
                    if (! $this->option('dry-run')) {
                        StoredFile::query()->whereKey($file->id)->update(['checksum_hmac' => $disk->hmacOfStored($file)]);
                    }
                }
            });
        $this->info(($this->option('dry-run') ? 'Akan ditandatangani: ' : 'Ditandatangani: ')."$signed berkas.");
        if ($broken > 0) {
            $this->error("$broken berkas hilang atau rusak.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function sha256(FileDisk $disk, StoredFile $file): ?string
    {
        $stream = $disk->filesystem()->readStream($file->path);
        if (! is_resource($stream)) {
            return null;
        }
        $ctx = hash_init('sha256');
        hash_update_stream($ctx, $stream);
        fclose($stream);

        return hash_final($ctx);
    }
}
