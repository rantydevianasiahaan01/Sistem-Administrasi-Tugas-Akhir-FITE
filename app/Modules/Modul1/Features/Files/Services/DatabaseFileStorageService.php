<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Services;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Files\FileMetadata;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Modules\Modul1\Features\Files\Models\StoredFile;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Implementasi asli kontrak publik FileStorageService (FR-M00-05, FR-M05-05; Spesifikasi Kontrak §3.6).
 *
 * - Disk privat (`modul1.files.disk`, default `local` = storage/app/private); berkas tidak pernah
 *   dilayani langsung, hanya lewat signed URL (FileAccessService, BR-42).
 * - Validasi lewat rule bersama `ValidUploadedFile` (ekstensi, MIME asli, ukuran).
 * - Checksum SHA-256 dihitung saat simpan dan diperiksa ulang saat unduh.
 * - Nama internal `NIM_Tahap_Jenis_vN.ext` (FileNaming); path fisik memakai UUID.
 *
 * Transaksi dipegang pemanggil (DoD 4); di sini hanya savepoint. Bila transaksi pemanggil
 * dibatalkan setelah berkas tertulis, berkas yatim dibersihkan `files:prune-orphans`.
 */
final class DatabaseFileStorageService implements FileStorageService
{
    public function __construct(
        private readonly FileNaming $naming,
        private readonly FileDisk $disk,
        private readonly GroupAccessGate $groups,
    ) {}

    public function store(UploadedFile $file, FileStoreRequest $request): FileMetadata
    {
        $this->validate($file, $request->rule);

        $series = $this->naming->series($request->ownerUserId ?? $request->uploadedBy, $request->stageId, $request->kind);

        return $this->write($file, $series, $request->uploadedBy, $request->groupId, $request->stageId)->toMetadata();
    }

    public function replace(int $fileId, UploadedFile $file, int $actorId): FileMetadata
    {
        $old = StoredFile::query()->find($fileId) ?? throw ResourceNotFoundException::for('File', $fileId);

        $mayReplace = $old->uploaded_by === $actorId
            || ($old->ta_group_id !== null && $this->groups->isMember($old->ta_group_id, $actorId));
        if (! $mayReplace) {
            throw NotAuthorizedException::for('mengganti file ini');
        }
        if (! $old->is_active) {
            throw RuleViolationException::because(
                [new Reason('file_inactive', 'Versi ini sudah digantikan versi yang lebih baru.')],
                'Hanya versi aktif yang dapat diganti.',
            );
        }

        // Versi baru wajib sama formatnya dengan versi lama; batas ukuran dari konfigurasi.
        $this->validate($file, new FileRule([$old->extension()], (int) config('modul1.files.default_max_mb', 10)));

        return DB::transaction(function () use ($old, $file, $actorId) {
            $locked = StoredFile::query()->lockForUpdate()->findOrFail($old->id);
            if (! $locked->is_active) {
                throw RuleViolationException::because(
                    [new Reason('file_inactive', 'Versi ini baru saja digantikan pengguna lain.')],
                    'Hanya versi aktif yang dapat diganti.',
                );
            }
            $locked->update(['is_active' => false]);

            return $this->write($file, $locked->seriesName(), $actorId, $locked->ta_group_id, $locked->stage_id)->toMetadata();
        });
    }

    public function validate(UploadedFile $file, FileRule $rule): void
    {
        Validator::make(['file' => $file], ['file' => ['required', new ValidUploadedFile($rule)]])->validate();
    }

    private function write(UploadedFile $file, string $series, int $uploadedBy, ?int $groupId, ?int $stageId): StoredFile
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $checksum = (string) hash_file('sha256', (string) $file->getRealPath());
        $hmac = $this->disk->hmacOfPath((string) $file->getRealPath()); // K-02
        $path = $this->disk->put($file, Str::uuid()->toString().'.'.$extension);

        try {
            return DB::transaction(function () use ($file, $series, $uploadedBy, $groupId, $stageId, $extension, $checksum, $hmac, $path) {
                $version = $this->naming->nextVersion($series, $groupId, $stageId);

                return StoredFile::query()->create([
                    'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
                    'stored_name' => $this->naming->fileName($series, $version, $extension),
                    'path' => $path,
                    'mime_type' => (string) ($file->getMimeType() ?? 'application/octet-stream'),
                    'size' => (int) $file->getSize(),
                    'checksum_sha256' => $checksum,
                    'checksum_hmac' => $hmac,
                    'version' => $version,
                    'is_active' => true,
                    'uploaded_by' => $uploadedBy,
                    'ta_group_id' => $groupId,
                    'stage_id' => $stageId,
                    'uploaded_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            $this->disk->delete($path);

            throw $e;
        }
    }
}
