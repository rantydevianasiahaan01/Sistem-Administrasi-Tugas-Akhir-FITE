<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Console;

use App\Modules\Modul1\Features\Files\Models\StoredFile;
use App\Modules\Modul1\Features\Files\Services\FileDisk;
use Illuminate\Console\Command;

/**
 * Menghapus berkas di disk yang tidak punya baris `files` (mis. transaksi pemanggil dibatalkan
 * setelah FileStorageService menulis berkas). Hanya berkas yang lebih tua dari
 * `modul1.files.orphan_grace_hours` (default 24 jam) supaya unggahan yang sedang berjalan aman.
 * Dijadwalkan harian di routes/console.php.
 */
final class PruneOrphanFiles extends Command
{
    protected $signature = 'files:prune-orphans {--dry-run : Hanya tampilkan, jangan hapus}';

    protected $description = 'Hapus berkas Modul 1 di disk yang tidak tercatat di tabel files';

    public function handle(FileDisk $disk): int
    {
        $fs = $disk->filesystem();
        $cutoff = now()->subHours((int) config('modul1.files.orphan_grace_hours', 24))->getTimestamp();
        $removed = 0;

        foreach (array_chunk($fs->allFiles($disk->directory()), 500) as $chunk) {
            $known = StoredFile::query()->whereIn('path', $chunk)->pluck('path')->flip();
            foreach ($chunk as $path) {
                if (isset($known[$path]) || $fs->lastModified($path) > $cutoff) {
                    continue;
                }
                $this->line(($this->option('dry-run') ? '[dry-run] ' : '').$path);
                if (! $this->option('dry-run')) {
                    $fs->delete($path);
                }
                $removed++;
            }
        }

        $this->info("$removed berkas yatim ".($this->option('dry-run') ? 'ditemukan.' : 'dihapus.'));

        return self::SUCCESS;
    }
}
