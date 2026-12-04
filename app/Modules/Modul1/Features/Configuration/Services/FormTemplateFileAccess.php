<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use App\Modules\Modul1\Features\Configuration\Models\FormTemplate;

/**
 * Hak lihat/unduh berkas template form (form_templates.file_id), didaftarkan lewat tag
 * modul1.file_access. Mengikuti FormTemplateService::canDownload.
 */
final class FormTemplateFileAccess implements FileAccessResolver
{
    public function __construct(private readonly FormTemplateService $templates) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $rows = FormTemplate::query()->where('file_id', $fileId)->get();
        if ($rows->isEmpty()) {
            return null;
        }
        $user = User::query()->find($userId);
        if ($user === null) {
            return false;
        }

        return $rows->contains(fn (FormTemplate $t) => $this->templates->canDownload($user, $t));
    }
}
