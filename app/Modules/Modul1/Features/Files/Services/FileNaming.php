<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Services;

use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\StageDirectory;
use App\Modules\Modul1\Features\Files\Models\StoredFile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Nama internal `NIM_Tahap_Jenis_vN.ext` (FR-M05-05; architect.md "File").
 * - NIM   : username pemilik (FileStoreRequest::ownerUserId, bila kosong pengunggah).
 * - Tahap : nama tahap dalam StudlyCase (StageDirectory milik Configuration), `Umum` bila tanpa tahap.
 * - Jenis : label jenis dari fitur pemanggil, huruf kecil + garis bawah.
 * - vN    : versi berikutnya dalam rangkaian yang sama (nama dasar + kelompok + tahap).
 */
final class FileNaming
{
    public function __construct(private readonly StageDirectory $stages) {}

    public function series(int $ownerUserId, ?int $stageId, string $kind): string
    {
        $nim = (string) User::query()->whereKey($ownerUserId)->value('username');
        $nim = trim((string) preg_replace('/[^A-Za-z0-9.-]+/', '-', $nim), '-') ?: 'user'.$ownerUserId;

        $stage = $stageId !== null ? $this->stages->find($stageId)?->name : null;
        $stage = $stage !== null
            ? (string) preg_replace('/[^A-Za-z0-9]/', '', Str::studly(Str::ascii($stage)))
            : 'Umum';

        $kind = trim((string) preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii($kind))), '_') ?: 'berkas';

        return "{$nim}_".($stage !== '' ? $stage : 'Tahap'.$stageId)."_{$kind}";
    }

    /**
     * Versi berikutnya untuk rangkaian ini. Wajib dipanggil di dalam transaksi: kunci advisory
     * per rangkaian mencegah dua unggahan serentak mendapat nomor versi yang sama.
     */
    public function nextVersion(string $series, ?int $groupId, ?int $stageId): int
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ["modul1.files:$series:$groupId:$stageId"]);

        return ((int) $this->versions($series, $groupId, $stageId)->max('version')) + 1;
    }

    /** @return Collection<int, StoredFile> semua versi satu rangkaian, urut versi */
    public function versions(string $series, ?int $groupId, ?int $stageId): Collection
    {
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $series).'\\_v%';

        return StoredFile::query()
            ->where('stored_name', 'like', $like)
            ->where('ta_group_id', $groupId)
            ->where('stage_id', $stageId)
            ->orderBy('version')
            ->get()
            ->filter(fn (StoredFile $f) => $f->seriesName() === $series)
            ->values();
    }

    public function fileName(string $series, int $version, string $extension): string
    {
        return "{$series}_v{$version}.".strtolower($extension);
    }
}
