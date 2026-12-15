<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Models;

use App\Contracts\Modul1\Files\FileMetadata;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Baris tabel `files` (ERD v1.8.1). Model privat fitur Files: fitur lain dan Modul 2 hanya
 * memegang `file_id` dan membaca lewat FileAccessService / FileStorageService (R2).
 *
 * Versi: satu "rangkaian" berkas dikenali dari nama internal tanpa akhiran `_vN.ext`
 * (`NIM_Tahap_Jenis`), bersama `ta_group_id` dan `stage_id`. Hanya satu versi yang aktif.
 *
 * @property int $id
 * @property string $original_name
 * @property string $stored_name
 * @property string $path
 * @property string $mime_type
 * @property int $size
 * @property string $checksum_sha256
 * @property string|null $checksum_hmac HMAC-SHA256 berkunci MODUL1_FILE_HMAC_KEY (K-02)
 * @property int $version
 * @property bool $is_active
 * @property int $uploaded_by
 * @property int|null $ta_group_id
 * @property int|null $stage_id
 * @property CarbonImmutable $uploaded_at
 */
final class StoredFile extends Model
{
    protected $table = 'files';

    protected $fillable = [
        'original_name', 'stored_name', 'path', 'mime_type', 'size', 'checksum_sha256', 'checksum_hmac',
        'version', 'is_active', 'uploaded_by', 'ta_group_id', 'stage_id', 'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'version' => 'integer',
            'is_active' => 'boolean',
            'uploaded_by' => 'integer',
            'ta_group_id' => 'integer',
            'stage_id' => 'integer',
            'uploaded_at' => 'immutable_datetime',
        ];
    }

    /** Nama internal tanpa `_vN.ext`, mis. `11S22001_SeminarProposal_bukti`. */
    public function seriesName(): string
    {
        return (string) preg_replace('/_v\d+(\.[^.]*)?$/', '', $this->stored_name);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->stored_name, PATHINFO_EXTENSION));
    }

    public function toMetadata(): FileMetadata
    {
        return new FileMetadata(
            id: $this->id,
            originalName: $this->original_name,
            storedName: $this->stored_name,
            mimeType: $this->mime_type,
            size: $this->size,
            checksumSha256: $this->checksum_sha256,
            version: $this->version,
            isActive: $this->is_active,
            uploadedBy: $this->uploaded_by,
            groupId: $this->ta_group_id,
            stageId: $this->stage_id,
            uploadedAt: $this->uploaded_at->toDateTimeImmutable(),
        );
    }
}
