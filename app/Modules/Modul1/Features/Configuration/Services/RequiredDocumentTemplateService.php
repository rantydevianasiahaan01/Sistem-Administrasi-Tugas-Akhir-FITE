<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Models\User;
use App\Modules\Modul1\Contracts\Configuration\RequiredDocumentTemplates;
use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

/**
 * Template berkas per dokumen wajib (13 Des 2026): Koordinator TA mengunggah template (mis. format proposal), mahasiswa
 * mengunduhnya di tab Dokumen kelompok lalu mengisi dan mengunggah dokumennya.
 */
final class RequiredDocumentTemplateService implements RequiredDocumentTemplates
{
    public const MAX_SIZE_MB = 10;

    public function __construct(private readonly FileStorageService $files) {}

    public static function rule(): FileRule
    {
        return new FileRule(['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'], self::MAX_SIZE_MB);
    }

    public function store(RequiredDocument $doc, UploadedFile $file, User $actor, string $field = 'template'): void
    {
        Validator::make([$field => $file], [$field => ['required', new ValidUploadedFile(self::rule())]])->validate();
        $meta = $this->files->store($file, new FileStoreRequest(uploadedBy: $actor->id, kind: 'template_dokumen_'.$doc->id, rule: self::rule()));
        $doc->forceFill(['template_file_id' => $meta->id])->save();
    }

    public function remove(RequiredDocument $doc): void
    {
        $doc->forceFill(['template_file_id' => null])->save();
    }

    public function forIds(array $requiredDocumentIds): array
    {
        return $requiredDocumentIds === [] ? [] : RequiredDocument::query()->whereIn('id', $requiredDocumentIds)
            ->whereNotNull('template_file_id')->pluck('template_file_id', 'id')->map(fn ($v) => (int) $v)->all();
    }
}
