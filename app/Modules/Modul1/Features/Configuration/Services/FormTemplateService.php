<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Models\User;
use App\Modules\Modul1\Features\Configuration\Models\FormTemplate;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Template form resmi (FR-M04-10; Route API v3 §5 `CP/form-templates`, §8.3 `/form-templates`).
 *
 * - Jenis: `mom`, `la`, `spm_sempro`. Berkas DOC/DOCX asli ≤ 5 MB (AC2) lewat FileStorageService.
 * - Unggahan baru menjadi versi aktif dan menonaktifkan versi sebelumnya dalam satu transaksi (AC3;
 *   partial unique index menjaga satu aktif per jenis).
 * - Pengelola: hanya Koordinator TA prodi itu (Q-15). Pengunduh: akun aktif prodi itu (MHS, DSN,
 *   KOOR) dan BAAF; versi lama hanya untuk Koordinator prodi dan BAAF.
 * - Template tidak masuk snapshot konfigurasi kelompok, jadi tidak menaikkan versi konfigurasi.
 */
final class FormTemplateService
{
    public const MAX_SIZE_MB = 5;

    public function __construct(
        private readonly FileStorageService $files,
        private readonly FileAccessService $access,
    ) {}

    public static function rule(): FileRule
    {
        return new FileRule(['doc', 'docx'], self::MAX_SIZE_MB);
    }

    public function upload(int $studyProgramId, int $periodId, string $type, UploadedFile $file, User $actor, string $field = 'file'): FormTemplate
    {
        Validator::make(['type' => $type, $field => $file], [
            'type' => ['required', Rule::in(array_keys(FormTemplate::TYPES))],
            $field => ['required', new ValidUploadedFile(self::rule())],
        ], ['type.in' => 'Jenis template harus mom, la, lembar_bimbingan, atau spm_sempro.'], ['type' => 'jenis template'])->validate();

        return DB::transaction(function () use ($studyProgramId, $periodId, $type, $file, $actor) {
            // Kunci versi aktif lebih dulu supaya dua unggahan serentak tidak bentrok di partial unique index.
            FormTemplate::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
                ->where('type', $type)->where('is_active', true)->lockForUpdate()->get();

            $meta = $this->files->store($file, new FileStoreRequest(
                uploadedBy: $actor->id, kind: 'template_'.$type, rule: self::rule(),
            ));

            FormTemplate::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
                ->where('type', $type)->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]);

            return FormTemplate::query()->create([
                'study_program_id' => $studyProgramId, 'academic_period_id' => $periodId, 'type' => $type,
                'file_id' => $meta->id, 'is_active' => true, 'uploaded_by' => $actor->id, 'uploaded_at' => now(),
            ]);
        });
    }

    /** @return array<string, FormTemplate|null> jenis → template aktif (null = belum ada) */
    public function active(int $studyProgramId, int $periodId): array
    {
        $rows = FormTemplate::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
            ->where('is_active', true)->get()->keyBy('type');

        return array_map(fn (string $type) => $rows->get($type), array_combine(array_keys(FormTemplate::TYPES), array_keys(FormTemplate::TYPES)));
    }

    /** @return Collection<int, FormTemplate> semua versi, terbaru dulu */
    public function history(int $studyProgramId, int $periodId): Collection
    {
        return FormTemplate::query()->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
            ->orderBy('type')->orderByDesc('uploaded_at')->orderByDesc('id')->get();
    }

    public function canDownload(User $user, FormTemplate $t): bool
    {
        if (! $user->is_active) {
            return false;
        }
        if ($user->isBaaf() || $user->isCoordinatorOf($t->study_program_id)) {
            return true;
        }

        return $t->is_active && $user->study_program_id === $t->study_program_id;
    }

    /** @return array<string, mixed> */
    public function present(FormTemplate $t, User $viewer): array
    {
        $file = null;
        try {
            $meta = $this->access->metadata($t->file_id, $viewer->id);
            $file = ['id' => $meta->id, 'original_name' => $meta->originalName, 'stored_name' => $meta->storedName, 'size' => $meta->size];
        } catch (ContractException) {
            // tidak berhak atas berkas: metadata berkas tidak ditampilkan
        }

        return [
            'id' => $t->id,
            'type' => $t->type,
            'type_label' => $t->typeLabel(),
            'is_active' => $t->is_active,
            'uploaded_at' => $t->uploaded_at->toIso8601String(),
            'uploaded_by' => User::query()->whereKey($t->uploaded_by)->first(['id', 'name'])?->only(['id', 'name']),
            'file' => $file,
        ];
    }

    /**
     * Daftar per jenis untuk prodi-periode (GET /form-templates, AC1, AC4).
     *
     * @return list<array<string, mixed>>
     */
    public function catalog(int $studyProgramId, int $periodId, User $viewer): array
    {
        $out = [];
        foreach ($this->active($studyProgramId, $periodId) as $type => $t) {
            $out[] = [
                'type' => $type,
                'type_label' => FormTemplate::TYPES[$type],
                'available' => $t !== null,
                'template' => $t !== null ? $this->present($t, $viewer) : null,
            ];
        }

        return $out;
    }
}
