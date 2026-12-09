<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * F12.4: ekspor Excel rekap TA dan jadwal asesmen oleh BAAF (Figma B11), per prodi (atau semua prodi FITE) dan periode.
 * Tidak memuat kolom nilai sama sekali (AC-F12.4-01); ekspor nilai hanya lewat akun Koordinator (F10.5).
 * Setiap ekspor tercatat di report_exports bertipe ta_recap_sk.
 */
final class RecapExportService
{
    public const REKAP = 'rekap';

    public const JADWAL = 'jadwal';

    private const ROLE_LABELS = ['supervisor_1' => 'p1', 'supervisor_2' => 'p2', 'examiner_1' => 'u1', 'examiner_2' => 'u2'];

    private const SUBMISSION_STATUS = [
        'submitted' => 'Menunggu Pembimbing', 'gate_passed' => 'Menunggu Pembimbing', 'gate_failed' => 'Belum memenuhi syarat',
        'supervisor_approved' => 'Menunggu Approval Koordinator', 'ready_to_schedule' => 'Siap dijadwalkan',
        'scheduled' => 'Terjadwal', 'completed' => 'Selesai', 'rejected' => 'Ditolak',
    ];

    /** @return list<string> nama periode unik, terbaru dulu, mis. "2026/2027" */
    public function periodNames(): array
    {
        return DB::table('academic_periods')->distinct()->orderByDesc('name')->pluck('name')->map(fn ($n) => (string) $n)->all();
    }

    /** @return array<int, string> id prodi → kode */
    public function programs(): array
    {
        return DB::table('study_programs')->where('is_active', true)->orderBy('code')->pluck('code', 'id')->map(fn ($c) => (string) $c)->all();
    }

    /**
     * Baris rekap TA: satu baris per kelompok resmi.
     *
     * @return list<array<string, string>>
     */
    public function recapRows(?int $programId, string $periodName): array
    {
        $groups = $this->groups($programId, $periodName);
        if ($groups->isEmpty()) {
            return [];
        }

        $ids = $groups->pluck('id')->all();
        $lecturers = $this->lecturers($ids);
        $members = DB::table('group_members as m')->join('users as u', 'u.id', '=', 'm.student_id')
            ->whereIn('m.ta_group_id', $ids)->where('m.is_active', true)->orderBy('u.username')
            ->get(['m.ta_group_id', 'u.username', 'u.name'])->groupBy('ta_group_id');
        $latest = DB::table('assessment_submissions as s')->join('stages as st', 'st.id', '=', 's.stage_id')
            ->whereIn('s.ta_group_id', $ids)->where('s.status', '<>', 'retake_required')
            ->orderByDesc('st.order')->orderByDesc('s.id')
            ->get(['s.ta_group_id', 's.status', 'st.name as stage'])->unique('ta_group_id')->keyBy('ta_group_id');
        $graduated = DB::table('graduation_letters')->whereIn('ta_group_id', $ids)->where('type', 'skl')->distinct()->pluck('ta_group_id')->all();

        return $groups->map(function (object $g) use ($lecturers, $members, $latest, $graduated): array {
            $l = $lecturers[$g->id] ?? [];
            $sub = $latest->get($g->id);

            return [
                'prodi' => (string) $g->program, 'periode' => (string) $g->period, 'kelompok' => (string) $g->official_code,
                'judul' => (string) ($g->current_title ?? ''),
                'anggota' => ($members->get($g->id) ?? collect())->map(fn ($m) => "{$m->username} – {$m->name}")->implode('; '),
                'p1' => $l['p1'] ?? '', 'p2' => $l['p2'] ?? '', 'u1' => $l['u1'] ?? '', 'u2' => $l['u2'] ?? '',
                'tahap' => in_array($g->id, $graduated, true) ? 'Kelulusan' : (string) ($sub->stage ?? 'Belum mengajukan'),
                'status' => in_array($g->id, $graduated, true) ? 'Lulus · SKL terbit' : (self::SUBMISSION_STATUS[$sub->status ?? ''] ?? ($sub === null ? 'Belum mengajukan' : (string) $sub->status)),
            ];
        })->values()->all();
    }

    /**
     * Baris jadwal asesmen yang sudah terbit.
     *
     * @return list<array<string, string>>
     */
    public function scheduleRows(?int $programId, string $periodName): array
    {
        $groups = $this->groups($programId, $periodName);
        if ($groups->isEmpty()) {
            return [];
        }

        $ids = $groups->pluck('id')->all();
        $byId = $groups->keyBy('id');
        $lecturers = $this->lecturers($ids);

        return DB::table('assessment_schedules as sch')
            ->join('assessment_submissions as s', 's.id', '=', 'sch.assessment_submission_id')
            ->join('stages as st', 'st.id', '=', 's.stage_id')
            ->leftJoin('rooms as r', 'r.id', '=', 'sch.room_id')
            ->whereIn('s.ta_group_id', $ids)->where('sch.status', 'published')
            ->orderBy('sch.exam_date')->orderBy('sch.start_time')
            ->get(['s.ta_group_id', 'st.name as stage', 'sch.exam_date', 'sch.start_time', 'sch.end_time', 'r.name as room', 'sch.meeting_url'])
            ->map(function (object $row) use ($byId, $lecturers): array {
                $g = $byId[$row->ta_group_id];
                $l = $lecturers[$row->ta_group_id] ?? [];
                $time = substr((string) $row->start_time, 0, 5).($row->end_time ? '–'.substr((string) $row->end_time, 0, 5) : '').' WIB';

                return [
                    'prodi' => (string) $g->program, 'kelompok' => (string) $g->official_code, 'judul' => (string) ($g->current_title ?? ''),
                    'tahap' => (string) $row->stage, 'tanggal' => (string) $row->exam_date, 'waktu' => $time,
                    'ruang' => (string) ($row->room ?? ''), 'zoom' => (string) ($row->meeting_url ?? ''),
                    'p1' => $l['p1'] ?? '', 'p2' => $l['p2'] ?? '', 'u1' => $l['u1'] ?? '', 'u2' => $l['u2'] ?? '',
                ];
            })->values()->all();
    }

    /**
     * Tulis Excel ke berkas sementara dan catat ekspornya; null bila data periode kosong (AC-F12.4-03).
     *
     * @return array{path: string, name: string}|null
     */
    public function export(string $kind, ?int $programId, string $periodName, int $requestedBy): ?array
    {
        $isRecap = $kind === self::REKAP;
        $rows = $isRecap ? $this->recapRows($programId, $periodName) : $this->scheduleRows($programId, $periodName);
        if ($rows === []) {
            return null;
        }

        $programLabel = $programId === null ? 'Semua prodi FITE' : ($this->programs()[$programId] ?? (string) $programId);
        $headers = $isRecap
            ? ['No', 'Prodi', 'Periode', 'Kelompok', 'Judul', 'Anggota (NIM – Nama)', 'Pembimbing 1', 'Pembimbing 2', 'Penguji 1', 'Penguji 2', 'Tahap terakhir', 'Status']
            : ['No', 'Prodi', 'Kelompok', 'Judul', 'Tahap', 'Tanggal', 'Waktu', 'Ruang', 'Tautan Zoom', 'Pembimbing 1', 'Pembimbing 2', 'Penguji 1', 'Penguji 2'];

        $path = tempnam(sys_get_temp_dir(), 'rekap').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $bold = (new Style)->withFontBold(true);
        $writer->addRow(Row::fromValuesWithStyle([($isRecap ? 'Rekap Tugas Akhir' : 'Jadwal Asesmen')." · {$programLabel} · {$periodName}"], $bold));
        $writer->addRow(Row::fromValues(['Diekspor '.now('Asia/Jakarta')->format('d-m-Y H:i').' WIB oleh BAAF · tanpa nilai']));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValuesWithStyle($headers, $bold));
        foreach ($rows as $i => $row) {
            $writer->addRow(Row::fromValues([$i + 1, ...array_values($row)]));
        }
        $writer->close();

        $periodId = $programId === null ? null
            : DB::table('academic_periods')->where('study_program_id', $programId)->where('name', $periodName)->orderByDesc('id')->value('id');
        DB::table('report_exports')->insert([
            'requested_by' => $requestedBy, 'type' => 'ta_recap_sk', 'academic_period_id' => $periodId, 'study_program_id' => $programId,
            'status' => 'done', 'finished_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $slug = str_replace(['/', ' '], ['-', '_'], $programLabel.'_'.$periodName);

        return ['path' => $path, 'name' => ($isRecap ? 'Rekap_TA_' : 'Jadwal_Asesmen_').$slug.'.xlsx'];
    }

    /** @return Collection<int, object> */
    private function groups(?int $programId, string $periodName)
    {
        return DB::table('ta_groups as g')
            ->join('academic_periods as p', 'p.id', '=', 'g.academic_period_id')
            ->join('study_programs as sp', 'sp.id', '=', 'g.study_program_id')
            ->where('p.name', $periodName)->whereNotNull('g.official_code')
            ->when($programId !== null, fn ($q) => $q->where('g.study_program_id', $programId))
            ->orderBy('sp.code')->orderBy('g.sequence_number')
            ->get(['g.id', 'g.official_code', 'g.current_title', 'sp.code as program', 'p.name as period']);
    }

    /**
     * @param  list<int>  $groupIds
     * @return array<int, array<string, string>> id kelompok → p1/p2/u1/u2 → nama dosen
     */
    private function lecturers(array $groupIds): array
    {
        $out = [];
        DB::table('group_lecturers as gl')->join('users as u', 'u.id', '=', 'gl.lecturer_id')
            ->whereIn('gl.ta_group_id', $groupIds)->where('gl.is_active', true)
            ->get(['gl.ta_group_id', 'gl.role', 'u.name'])
            ->each(function (object $r) use (&$out): void {
                if (isset(self::ROLE_LABELS[$r->role])) {
                    $out[$r->ta_group_id][self::ROLE_LABELS[$r->role]] = (string) $r->name;
                }
            });

        return $out;
    }
}
