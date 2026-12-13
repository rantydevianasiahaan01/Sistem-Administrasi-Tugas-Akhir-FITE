<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\Configuration\Models\RequiredDocument;
use App\Modules\Modul1\Features\Configuration\Models\Stage;
use App\Shared\Validation\ValidUploadedFile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Dokumen wajib per tahap (FR-M01-04; Route API v3 §5 `CP/stages/{stage}/required-documents`).
 *
 * - Nama unik per tahap (tanpa beda huruf besar/kecil) → 422.
 * - `allowed_formats`: daftar ekstensi yang dikenal rule ValidUploadedFile, disimpan "pdf,docx".
 * - `max_size_mb` > 0 (maks. 100), `scope` per_group/per_student, batas Turnitin/GenAI 0–100 (opsional).
 * - Setiap perubahan menaikkan versi konfigurasi prodi-periode (R-16/BR-36); kelompok yang sudah
 *   dibentuk tetap memakai snapshot-nya.
 * - `requires_coordinator_validation`: setelah disetujui pembimbing, dokumen masih divalidasi Koordinator TA
 *   (mis. LA MoM per kegiatan, prototipe v6).
 * - Hapus ditolak (409) bila periode sudah punya kelompok (snapshot merujuk id dokumen) atau sudah
 *   ada unggahan; gantinya nonaktifkan (`is_active = false`).
 */
final class RequiredDocumentService
{
    public const MAX_SIZE_MB = 100;

    public function __construct(
        private readonly ConfigurationVersion $version,
    ) {}

    /** @return Collection<int, RequiredDocument> */
    public function forStage(Stage $stage): Collection
    {
        return RequiredDocument::query()->where('stage_id', $stage->id)->orderBy('id')->get();
    }

    /** @return Collection<int, RequiredDocument> semua dokumen wajib periode, urut tahap */
    public function forPeriod(int $studyProgramId, int $periodId): Collection
    {
        return RequiredDocument::query()
            ->join('stages', 'stages.id', '=', 'required_documents.stage_id')
            ->where('stages.study_program_id', $studyProgramId)
            ->where('stages.academic_period_id', $periodId)
            ->orderBy('stages.order')->orderBy('required_documents.id')
            ->select('required_documents.*')
            ->get();
    }

    /** @param array<string, mixed> $input */
    public function create(Stage $stage, array $input): RequiredDocument
    {
        $data = $this->validated($input, false);

        return DB::transaction(function () use ($stage, $data) {
            $this->assertNameFree($stage->id, $data['name']);
            $doc = RequiredDocument::query()->create([...$data, 'stage_id' => $stage->id, 'is_active' => $data['is_active'] ?? true]);
            $this->version->bump($stage->study_program_id, $stage->academic_period_id);

            return $doc->refresh();
        });
    }

    /** @param array<string, mixed> $input */
    public function update(RequiredDocument $doc, Stage $stage, array $input): RequiredDocument
    {
        $data = $this->validated($input, true);

        return DB::transaction(function () use ($doc, $stage, $data) {
            if (isset($data['name'])) {
                $this->assertNameFree($stage->id, $data['name'], $doc->id);
            }
            $doc->fill($data);
            if ($doc->isDirty()) {
                $doc->save();
                $this->version->bump($stage->study_program_id, $stage->academic_period_id);
            }

            return $doc->refresh();
        });
    }

    /** Hapus hanya selama periode belum punya kelompok; setelah itu cukup dinonaktifkan. */
    /**
     * Jumlah unggahan kelompok per dokumen wajib, untuk konfirmasi hapus (13 Des 2026).
     *
     * @param  list<int>  $ids
     * @return array<int, int> id dokumen wajib => jumlah unggahan
     */
    public function uploadCounts(array $ids): array
    {
        return $ids === [] ? [] : DB::table('document_submissions')->whereIn('required_document_id', $ids)
            ->selectRaw('required_document_id, count(*) as n')->groupBy('required_document_id')
            ->pluck('n', 'required_document_id')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * Hapus dokumen wajib beserta unggahan kelompoknya (13 Des 2026): unggahan, review pembimbing (cascade), dan hasil
     * Turnitin/GenAI ikut dihapus. Ditolak bila dokumen dipakai artefak akhir kelulusan (data Modul 2).
     *
     * @return int jumlah unggahan yang ikut dihapus
     */
    public function delete(RequiredDocument $doc, Stage $stage): int
    {
        if (DB::table('final_artifacts')->where('required_document_id', $doc->id)->exists()) {
            throw $this->inUse('Dokumen ini dipakai artefak akhir kelulusan. Nonaktifkan sebagai gantinya.');
        }

        return DB::transaction(function () use ($doc, $stage): int {
            $subs = DB::table('document_submissions')->where('required_document_id', $doc->id)->pluck('id')->all();
            if ($subs !== []) {
                DB::table('similarity_checks')->whereIn('document_submission_id', $subs)->delete();
                DB::table('document_submissions')->whereIn('id', $subs)->delete(); // document_reviews ikut (cascade)
            }
            $doc->delete();
            $this->version->bump($stage->study_program_id, $stage->academic_period_id);

            return count($subs);
        });
    }

    /** @return list<string> ekstensi yang boleh dipilih */
    public static function knownFormats(): array
    {
        return array_keys(ValidUploadedFile::MIME_MAP);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function validated(array $input, bool $partial): array
    {
        if (isset($input['allowed_formats'])) {
            $input['allowed_formats'] = self::normalizeFormats($input['allowed_formats']);
        }
        $req = $partial ? 'sometimes' : 'required';

        $data = Validator::make($input, [
            'name' => [$req, 'string', 'max:150'],
            'allowed_formats' => [$req, 'array', 'min:1'],
            'allowed_formats.*' => [Rule::in(self::knownFormats())],
            'max_size_mb' => [$req, 'integer', 'min:1', 'max:'.self::MAX_SIZE_MB],
            'scope' => [$req, Rule::in(['per_group', 'per_student'])],
            'is_required' => ['sometimes', 'boolean'],
            'requires_coordinator_validation' => ['sometimes', 'boolean'],
            'turnitin_limit' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
            'genai_limit' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'max_size_mb.min' => 'Ukuran maksimal harus lebih dari 0 MB.',
            'allowed_formats.*.in' => 'Format :input tidak dikenal. Pilih dari: '.implode(', ', self::knownFormats()).'.',
            'turnitin_limit.between' => 'Batas Turnitin harus 0–100%.',
            'genai_limit.between' => 'Batas GenAI harus 0–100%.',
        ], [
            'name' => 'nama dokumen', 'allowed_formats' => 'format file', 'max_size_mb' => 'ukuran maksimal',
            'scope' => 'cakupan', 'turnitin_limit' => 'batas Turnitin', 'genai_limit' => 'batas GenAI',
        ])->validate();

        if (isset($data['name'])) {
            $data['name'] = trim((string) $data['name']);
        }
        if (isset($data['allowed_formats'])) {
            $data['allowed_formats'] = implode(',', $data['allowed_formats']);
        }
        foreach (['turnitin_limit', 'genai_limit'] as $k) {
            if (array_key_exists($k, $data) && $data[$k] !== null) {
                $data[$k] = round((float) $data[$k], 2);
            }
        }

        return $data;
    }

    /** "PDF, .docx" atau ['pdf','DOCX'] → ['pdf','docx'] (unik, huruf kecil). */
    public static function normalizeFormats(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_unique(array_filter(array_map(
            static fn ($f) => strtolower(trim((string) $f, " .\t")),
            $items,
        ))));
    }

    private function assertNameFree(int $stageId, string $name, ?int $exceptId = null): void
    {
        $taken = RequiredDocument::query()
            ->where('stage_id', $stageId)
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->when($exceptId, fn ($q) => $q->where('id', '<>', $exceptId))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages(['name' => 'Nama dokumen sudah dipakai di tahap ini.']);
        }
    }

    private function inUse(string $alasan): RuleViolationException
    {
        return new RuleViolationException(
            'Dokumen wajib tidak dapat dihapus.',
            [new Reason('required_document_in_use', $alasan)],
        );
    }
}
