<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\FinalGrades\Services;

use App\Contracts\Modul1\MasterData\PeriodReader;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * F10.5: ekspor nilai akhir final (difinalisasi atau dipublikasikan) satu prodi dan periode ke Excel (.xlsx, OpenSpout).
 * Satu baris per mahasiswa: kelompok, judul, nilai dan grade TA-I serta TA-II, dan status. Tercatat di report_exports.
 */
final class FinalGradeExportService
{
    public function __construct(
        private readonly PeriodReader $periods,
        private readonly GradeConverterService $converter,
    ) {}

    /**
     * Baris nilai final, diurutkan menurut kelompok lalu NIM.
     *
     * @return list<array{nim: string, name: string, group: string, title: string, ta_1: ?array{score: int, raw: float, letter: string}, ta_2: ?array{score: int, raw: float, letter: string}, status: string}>
     */
    public function rows(int $studyProgramId, int $periodId): array
    {
        $grades = DB::table('final_grades as f')
            ->join('ta_groups as g', 'g.id', '=', 'f.ta_group_id')
            ->join('users as u', 'u.id', '=', 'f.student_id')
            ->where('g.study_program_id', $studyProgramId)->where('f.academic_period_id', $periodId)
            ->whereIn('f.status', ['finalized', 'published'])
            ->orderBy('g.official_code')->orderBy('u.username')
            ->get(['f.student_id', 'f.ta_group_id', 'f.phase', 'f.final_score', 'f.letter', 'f.status', 'g.official_code', 'g.current_title', 'u.name', 'u.username']);

        $rows = [];
        foreach ($grades as $grade) {
            $rows[$grade->student_id] ??= [
                'nim' => (string) $grade->username, 'name' => (string) $grade->name, 'group' => (string) $grade->official_code,
                'title' => (string) $grade->current_title, 'ta_1' => null, 'ta_2' => null, 'status' => 'published',
            ];
            $rows[$grade->student_id][$grade->phase] = [
                'score' => $this->converter->displayScore((float) $grade->final_score), 'raw' => (float) $grade->final_score, 'letter' => (string) $grade->letter,
            ];
            if ($grade->status === 'finalized') {
                $rows[$grade->student_id]['status'] = 'finalized';
            }
        }

        return array_values($rows);
    }

    /**
     * Tulis berkas Excel ke folder sementara dan catat ekspornya; null bila tidak ada nilai final (AC-F10.5-03).
     *
     * @return array{path: string, name: string}|null
     */
    public function export(int $studyProgramId, int $periodId, int $requestedBy): ?array
    {
        $rows = $this->rows($studyProgramId, $periodId);

        if ($rows === []) {
            return null;
        }

        $program = $this->periods->studyProgram($studyProgramId)->code;
        $period = $this->periods->find($periodId);
        $periodLabel = $period === null ? (string) $periodId : $period->name.' '.($period->semester === 'odd' ? 'Ganjil' : 'Genap');

        $path = tempnam(sys_get_temp_dir(), 'nilai').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValuesWithStyle(["Nilai Akhir Tugas Akhir · {$program} · {$periodLabel}"], (new Style)->withFontBold(true)));
        $writer->addRow(Row::fromValues(['Diekspor '.now('Asia/Jakarta')->format('d-m-Y H:i').' WIB · nilai = angka tampil (dibulatkan ke atas), nilai asli di kolom terpisah']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle(
            ['No', 'NIM', 'Nama', 'Kelompok', 'Judul', 'Nilai TA-I', 'Grade TA-I', 'Nilai asli TA-I', 'Nilai TA-II', 'Grade TA-II', 'Nilai asli TA-II', 'Status'],
            (new Style)->withFontBold(true),
        ));

        foreach ($rows as $i => $row) {
            $writer->addRow(Row::fromValues([
                $i + 1, $row['nim'], $row['name'], $row['group'], $row['title'],
                $row['ta_1']['score'] ?? '', $row['ta_1']['letter'] ?? '', $row['ta_1']['raw'] ?? '',
                $row['ta_2']['score'] ?? '', $row['ta_2']['letter'] ?? '', $row['ta_2']['raw'] ?? '',
                $row['status'] === 'published' ? 'Dipublikasikan' : 'Difinalisasi',
            ]));
        }
        $writer->close();

        DB::table('report_exports')->insert([
            'requested_by' => $requestedBy, 'type' => 'final_grades', 'academic_period_id' => $periodId, 'study_program_id' => $studyProgramId,
            'status' => 'done', 'finished_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return ['path' => $path, 'name' => 'Nilai_Akhir_'.$program.'_'.str_replace(['/', ' '], ['-', '_'], $periodLabel).'.xlsx'];
    }
}
