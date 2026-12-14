<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Files\Http\Resources;

use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\StageRef;
use App\Modules\Modul1\Features\Files\Models\StoredFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * Metadata file (Route API §4.4 `GET /files/{file}`). Path fisik di disk tidak pernah dikirim.
 *
 * @property StoredFile $resource
 */
final class FileResource extends JsonResource
{
    /** @param array{stage: ?StageRef, versions: Collection<int, StoredFile>, can_download: bool} $extra */
    public function __construct(StoredFile $file, private readonly array $extra)
    {
        parent::__construct($file);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $f = $this->resource;
        $stage = $this->extra['stage'];
        $active = $this->extra['versions']->firstWhere('is_active', true);

        return [
            'id' => $f->id,
            'original_name' => $f->original_name,
            'stored_name' => $f->stored_name,
            'mime_type' => $f->mime_type,
            'size' => $f->size,
            'checksum_sha256' => $f->checksum_sha256,
            'version' => $f->version,
            'is_active' => $f->is_active,
            'active_version_id' => $active?->id,
            'uploaded_by' => User::query()->whereKey($f->uploaded_by)->first(['id', 'username', 'name'])?->only(['id', 'username', 'name']),
            'ta_group_id' => $f->ta_group_id,
            'stage' => $stage !== null ? ['id' => $stage->id, 'name' => $stage->name] : null,
            'uploaded_at' => $f->uploaded_at->toIso8601String(),
            'versions' => $this->extra['versions']->map(fn (StoredFile $v) => [
                'id' => $v->id,
                'version' => $v->version,
                'is_active' => $v->is_active,
                'uploaded_at' => $v->uploaded_at->toIso8601String(),
            ])->values()->all(),
            'can_download' => $this->extra['can_download'],
        ];
    }
}
