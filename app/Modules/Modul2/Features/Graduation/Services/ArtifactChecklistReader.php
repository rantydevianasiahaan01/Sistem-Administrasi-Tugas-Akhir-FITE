<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Graduation\Services;

use App\Modules\Modul2\Features\Graduation\Data\ChecklistItem;
use Illuminate\Support\Facades\DB;

/**
 * Checklist artefak akhir per prodi dan periode (F11.1, AC-F11.1-01).
 *
 * Butir dibaca dari konfigurasi prodi, bukan ditanam di kode: Koordinator membuat tahap bernama "Artefak Akhir"
 * (Modul 1 › Konfigurasi › Tahapan) lalu mengisi Dokumen Wajib tahap itu. Format "url"/"link" menandai butir tautan.
 */
final class ArtifactChecklistReader
{
    public const STAGE_NAME = 'Artefak Akhir';

    /** @return list<ChecklistItem> butir aktif, urut sesuai urutan input Koordinator */
    public function items(int $studyProgramId, int $periodId): array
    {
        $stageId = $this->stageId($studyProgramId, $periodId);

        if ($stageId === null) {
            return [];
        }

        return DB::table('required_documents')->where('stage_id', $stageId)->where('is_active', true)->orderBy('id')
            ->get(['id', 'name', 'allowed_formats', 'max_size_mb', 'scope', 'is_required'])
            ->map(static fn (object $row): ChecklistItem => ChecklistItem::fromRow($row))
            ->all();
    }

    public function stageId(int $studyProgramId, int $periodId): ?int
    {
        $id = DB::table('stages')->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
            ->where('is_active', true)->whereRaw('lower(name) = ?', [mb_strtolower(self::STAGE_NAME)])->value('id');

        return $id === null ? null : (int) $id;
    }

    /** Kode prodi untuk judul kartu, mis. "S1IF". */
    public function programCode(int $studyProgramId): string
    {
        return (string) DB::table('study_programs')->where('id', $studyProgramId)->value('code');
    }
}
