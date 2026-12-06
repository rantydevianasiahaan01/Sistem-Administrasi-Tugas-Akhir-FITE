<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Shared\Spreadsheet\SpreadsheetWriter;

/**
 * Data SK Pembimbing (FR-M03-07, Route API GET /exports/supervisor-sk): satu baris per mahasiswa dari kelompok yang
 * pembimbingnya sudah dipublikasikan dan judulnya disetujui. Kelompok lain dilewati dan dihitung (X-Skipped-Groups).
 */
final class SupervisorSkService
{
    public const HEADERS = ['No', 'NIM', 'Nama Mahasiswa', 'Kode Kelompok', 'Judul Tugas Akhir', 'Pembimbing Utama', 'Pembimbing Pendamping'];

    public function __construct(
        private readonly GroupReader $groups,
        private readonly GroupAccessGate $gate,
        private readonly SpreadsheetWriter $writer,
    ) {}

    /** @return array{rows: list<array<string,string>>, skipped: int} */
    public function rows(int $studyProgramId, ?int $periodId): array
    {
        $rows = [];
        $skipped = 0;
        foreach ($this->groups->groupIdsInProgram($studyProgramId, $periodId) as $id) {
            $g = $this->gate->summary($id);
            if (! $g->supervisorsPublished || $g->currentTitle === null || $g->members === []) {
                $skipped++;

                continue;
            }
            $by = fn (GroupRole $r) => collect($g->lecturers)->firstWhere('role', $r)?->name ?? '';
            foreach ($g->members as $m) {
                $rows[] = ['nim' => $m->username, 'name' => $m->name, 'code' => $g->officialCode, 'title' => $g->currentTitle,
                    'p1' => $by(GroupRole::PrimarySupervisor), 'p2' => $by(GroupRole::SecondarySupervisor)];
            }
        }
        usort($rows, fn ($a, $b) => [$a['code'], $a['nim']] <=> [$b['code'], $b['nim']]);

        return ['rows' => $rows, 'skipped' => $skipped];
    }

    /** @return array{path: string, skipped: int} */
    public function export(int $studyProgramId, ?int $periodId): array
    {
        $data = $this->rows($studyProgramId, $periodId);
        $lines = [];
        foreach ($data['rows'] as $i => $r) {
            $lines[] = [(string) ($i + 1), $r['nim'], $r['name'], $r['code'], $r['title'], $r['p1'], $r['p2']];
        }

        return ['path' => $this->writer->write(self::HEADERS, $lines, 'SK Pembimbing'), 'skipped' => $data['skipped']];
    }
}
