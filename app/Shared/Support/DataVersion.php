<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Nomor versi data aplikasi: naik setiap ada penulisan ke basis data (selain tabel teknis sesi/cache/antrean).
 * Dipakai sebagai bagian kunci cache hasil hitungan yang mahal (mis. lencana menu), sehingga hasil itu boleh
 * disimpan lintas permintaan tanpa pernah basi: begitu ada data berubah, kuncinya berganti dan dihitung ulang.
 *
 * Naik segera pada penulisan pertama dalam satu permintaan dan sekali lagi di akhir permintaan bila masih ada
 * penulisan sesudahnya (impor ribuan baris tetap hanya dua kali tulis cache).
 */
final class DataVersion
{
    private const KEY = 'fite:data-version';

    /** Tabel teknis yang tidak mengubah data bisnis. */
    private const IGNORED = '/^\s*(?:insert\s+into|update|delete\s+from)\s+"?(sessions|cache|cache_locks|jobs|job_batches|failed_jobs|personal_access_tokens)"?\b/i';

    private bool $bumpedOnce = false;

    private bool $dirtyAfterBump = false;

    public function current(): int
    {
        try {
            return (int) Cache::get(self::KEY, 0);
        } catch (Throwable) {
            return 0;
        }
    }

    /** Dipanggil untuk setiap kueri tulis (SharedServiceProvider). */
    public function noteWrite(string $sql): void
    {
        if (preg_match(self::IGNORED, $sql) === 1) {
            return;
        }
        if (! $this->bumpedOnce) {
            $this->bumpedOnce = true;
            $this->bump();

            return;
        }
        $this->dirtyAfterBump = true;
    }

    /** Akhir permintaan: naikkan lagi bila ada penulisan setelah kenaikan pertama. */
    public function settle(): void
    {
        if ($this->dirtyAfterBump) {
            $this->dirtyAfterBump = false;
            $this->bump();
        }
    }

    private function bump(): void
    {
        try {
            Cache::forever(self::KEY, $this->current() + 1);
        } catch (Throwable) {
            // cache tidak tersedia: pemakai jatuh ke perhitungan langsung
        }
    }
}
