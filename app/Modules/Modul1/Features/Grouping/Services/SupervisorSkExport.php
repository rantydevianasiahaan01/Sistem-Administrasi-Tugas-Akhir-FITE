<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Models\Group;
use App\Modules\Modul1\Features\Grouping\Models\GroupLecturer;
use App\Modules\Modul1\Features\Grouping\Models\GroupMember;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Data SK Pembimbing per periode (FR-M03-07 AC1–AC2; Route API v3 §7.3 `GET /exports/supervisor-sk`).
 *
 * - Aktor: Koordinator TA (hanya periode prodinya; tanpa `period_id` = periode aktif prodinya) dan BAAF
 *   (semua prodi; `period_id` wajib).
 * - Satu baris per mahasiswa anggota aktif: kode kelompok, NIM, nama, kelas, judul, Pembimbing 1 dan 2
 *   (username = NIP/kode dosen, nama).
 * - Hanya kelompok yang pembimbingnya sudah dipublikasikan dan punya Pembimbing 1 serta anggota aktif.
 *   Sisanya dilewati dan dilaporkan (header `X-Skipped-Groups` berisi kode kelompok, dipisah koma).
 * - Tidak ada kelompok yang bisa diekspor → 409 `no_published_groups`.
 * - Penerbitan SK (PDF bertanda tangan Dekan, di luar sistem) lewat pengumuman berlampiran (FR-M00-08).
 */
final class SupervisorSkExport
{
    public const HEADERS = [
        'No', 'Kode Kelompok', 'Nama Kelompok', 'NIM', 'Nama Mahasiswa', 'Kelas', 'Judul TA',
        'NIP/Kode Pembimbing 1', 'Pembimbing 1', 'NIP/Kode Pembimbing 2', 'Pembimbing 2',
    ];

    public const REASONS = [
        'supervisors_unpublished' => 'Pembimbing belum dipublikasikan',
        'no_primary_supervisor' => 'Belum ada Pembimbing 1',
        'no_members' => 'Tidak ada anggota aktif',
    ];

    public function __construct(
        private readonly PeriodReader $periods,
        private readonly SpreadsheetWriter $writer,
    ) {}

    public function canExport(User $user): bool
    {
        return $user->is_active && ($user->isBaaf() || ($user->isCoordinator() && $user->study_program_id !== null));
    }

    /**
     * Periode yang diekspor, sesuai hak pengguna.
     *
     * @throws AccessDeniedHttpException Koordinator meminta periode prodi lain
     * @throws ResourceNotFoundException periode tidak ada / prodi belum punya periode aktif
     * @throws ValidationException BAAF tanpa `period_id`
     */
    public function period(User $user, ?int $periodId): PeriodData
    {
        if (! $this->canExport($user)) {
            throw new AccessDeniedHttpException('Data SK Pembimbing hanya untuk Koordinator TA dan BAAF.');
        }

        if ($periodId === null) {
            if ($user->isBaaf()) {
                throw ValidationException::withMessages(['period_id' => 'Pilih periode yang diekspor.']);
            }
            $period = $this->periods->activePeriod((int) $user->study_program_id);
            if ($period === null) {
                throw new ResourceNotFoundException('Prodi Anda belum punya periode aktif. Pilih periode.');
            }

            return $period;
        }

        $period = $this->periods->find($periodId) ?? throw new ResourceNotFoundException('Periode tidak ditemukan.');
        if (! $user->isBaaf() && $period->studyProgramId !== $user->study_program_id) {
            throw new AccessDeniedHttpException('Koordinator hanya dapat mengekspor data SK prodinya sendiri.');
        }

        return $period;
    }

    /**
     * @return array{
     *   rows: list<array<string, string|null>>,
     *   skipped: list<array{id: int, code: string, name: string, reason: string, reason_label: string}>,
     *   groups: int
     * }
     */
    public function preview(PeriodData $period): array
    {
        $groups = Group::query()
            ->where('study_program_id', $period->studyProgramId)
            ->where('academic_period_id', $period->id)
            ->with(['activeMembers.student:id,name,username,class', 'activeLecturers.lecturer:id,name,username'])
            ->orderBy('sequence_number')
            ->get();

        $rows = [];
        $skipped = [];
        $included = 0;
        foreach ($groups as $group) {
            $lecturers = $group->activeLecturers->keyBy('role');
            /** @var GroupLecturer|null $p1 */
            $p1 = $lecturers->get('supervisor_1');
            /** @var GroupLecturer|null $p2 */
            $p2 = $lecturers->get('supervisor_2');

            $reason = match (true) {
                ! $group->is_published => 'supervisors_unpublished',
                $p1 === null => 'no_primary_supervisor',
                $group->activeMembers->isEmpty() => 'no_members',
                default => null,
            };
            if ($reason !== null) {
                $skipped[] = ['id' => $group->id, 'code' => $group->official_code, 'name' => $group->name,
                    'reason' => $reason, 'reason_label' => self::REASONS[$reason]];

                continue;
            }

            $included++;
            foreach ($group->activeMembers as $member) {
                /** @var GroupMember $member */
                $rows[] = [
                    'group_id' => (string) $group->id,
                    'group_code' => $group->official_code,
                    'group_name' => $group->name,
                    'nim' => (string) $member->student?->username,
                    'student_name' => (string) $member->student?->name,
                    'class' => $member->student?->class,
                    'title' => $group->current_title,
                    'supervisor_1_code' => (string) $p1->lecturer?->username,
                    'supervisor_1_name' => (string) $p1->lecturer?->name,
                    'supervisor_2_code' => $p2?->lecturer?->username,
                    'supervisor_2_name' => $p2?->lecturer?->name,
                ];
            }
        }

        return ['rows' => $rows, 'skipped' => $skipped, 'groups' => $included];
    }

    /**
     * Berkas .xlsx sementara (pemanggil menghapusnya setelah dikirim).
     *
     * @param  array{rows: list<array<string, string|null>>, skipped: list<array<string, mixed>>, groups: int}  $preview
     *
     * @throws RuleViolationException tidak ada kelompok yang bisa diekspor
     */
    public function file(array $preview): string
    {
        if ($preview['rows'] === []) {
            throw new RuleViolationException(
                'Belum ada kelompok yang bisa diekspor untuk SK Pembimbing.',
                [new Reason('no_published_groups', 'Publikasikan pembimbing kelompok lebih dulu (Penetapan Pembimbing).')],
            );
        }

        $lines = [];
        foreach ($preview['rows'] as $i => $r) {
            $lines[] = [
                (string) ($i + 1), $r['group_code'], $r['group_name'], $r['nim'], $r['student_name'], (string) $r['class'],
                (string) $r['title'], $r['supervisor_1_code'], $r['supervisor_1_name'],
                (string) $r['supervisor_2_code'], (string) $r['supervisor_2_name'],
            ];
        }

        return $this->writer->write(self::HEADERS, $lines, 'SK Pembimbing');
    }

    public function filename(PeriodData $period): string
    {
        $program = $this->periods->studyProgram($period->studyProgramId);

        $semester = ['odd' => 'Ganjil', 'even' => 'Genap'][$period->semester] ?? $period->semester;

        // "2026/2027" → "2026_2027"; contoh: Data_SK_Pembimbing_IF_2026_2027_Ganjil.xlsx
        return 'Data_SK_Pembimbing_'.preg_replace('/[^A-Za-z0-9]+/', '', Str::ascii($program->code)).'_'
            .trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', Str::ascii($period->name.' '.$semester)), '_').'.xlsx';
    }

    /**
     * Nilai header X-Skipped-Groups: kode kelompok yang dilewati, dipisah koma (ASCII).
     *
     * @param  list<array{code: string}>  $skipped
     */
    public static function skippedHeader(array $skipped): string
    {
        return implode(',', array_map(fn (array $s) => Str::ascii($s['code']), $skipped));
    }
}
