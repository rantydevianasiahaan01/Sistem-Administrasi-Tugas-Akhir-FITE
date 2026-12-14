<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\MasterData\Data\PeriodStatus;
use App\Modules\Modul1\Features\MasterData\Models\AcademicPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Aturan bisnis periode akademik (FR-M00-04, BR-35). Hak akses dicek Policy di pemanggil.
 *
 * - Nama + semester unik per prodi → 409.
 * - Hanya satu periode aktif per prodi → aktivasi kedua 409 (AC3); partial unique index
 *   menjadi lapis terakhir bila terjadi balapan (23505 → 409 di handler global).
 * - Hapus hanya periode yang belum dipakai dan tidak aktif; selain itu 409 dengan
 *   reasons[] berisi data yang memakainya. Pengganti hapus = nonaktifkan.
 */
final class AcademicPeriodService
{
    /**
     * Tabel yang merujuk academic_periods. Diperiksa sebelum hapus karena
     * timeline_activities memakai ON DELETE CASCADE (FK lain sudah RESTRICT).
     */
    private const USAGES = [
        'program_configurations' => 'konfigurasi prodi',
        'stages' => 'tahap',
        'timeline_activities' => 'kegiatan timeline',
        'eligibility_requirements' => 'syarat kelayakan',
        'assessment_components' => 'komponen penilaian',
        'grade_scales' => 'skala nilai',
        'result_classifications' => 'klasifikasi hasil',
        'form_templates' => 'template form',
        'ta_registrations' => 'pendaftaran TA',
        'ta_groups' => 'kelompok TA',
    ];

    /** @param array{study_program_id: int, name: string, semester: string, start_date: string, end_date: string} $data */
    public function create(array $data): AcademicPeriod
    {
        $this->assertUnique((int) $data['study_program_id'], $data['name'], $data['semester']);

        return AcademicPeriod::query()->create($data + ['status' => PeriodStatus::Draft->value])->refresh();
    }

    /** @param array{name: string, semester: string, start_date: string, end_date: string} $data */
    public function update(AcademicPeriod $period, array $data): AcademicPeriod
    {
        $this->assertUnique($period->study_program_id, $data['name'], $data['semester'], $period->id);

        $period->fill($data)->save();

        return $period->refresh();
    }

    public function activate(AcademicPeriod $period): AcademicPeriod
    {
        if ($period->status === PeriodStatus::Active) {
            return $period;
        }

        return DB::transaction(function () use ($period) {
            $active = AcademicPeriod::query()
                ->where('study_program_id', $period->study_program_id)
                ->where('status', PeriodStatus::Active->value)
                ->lockForUpdate()
                ->first();

            if ($active !== null) {
                throw new RuleViolationException('Prodi ini sudah punya periode aktif.', [
                    new Reason('active_period_exists', "Nonaktifkan periode {$active->name} ({$this->semesterLabel($active->semester)}) lebih dulu."),
                ]);
            }

            $period->forceFill(['status' => PeriodStatus::Active->value])->save();

            return $period->refresh();
        });
    }

    public function deactivate(AcademicPeriod $period): AcademicPeriod
    {
        $period->forceFill(['status' => PeriodStatus::Inactive->value])->save();

        return $period->refresh();
    }

    public function delete(AcademicPeriod $period): void
    {
        $reasons = [];
        if ($period->status === PeriodStatus::Active) {
            $reasons[] = new Reason('period_active', 'Periode masih aktif. Nonaktifkan lebih dulu.');
        }
        foreach ($this->usages($period) as $label) {
            $reasons[] = new Reason('period_in_use', "Periode sudah dipakai oleh $label.");
        }

        if ($reasons !== []) {
            throw new RuleViolationException('Periode tidak dapat dihapus. Nonaktifkan saja bila tidak dipakai lagi.', $reasons);
        }

        $period->delete();
    }

    /** @return list<string> label data yang memakai periode ini */
    public function usages(AcademicPeriod $period): array
    {
        $used = [];
        foreach (self::USAGES as $table => $label) {
            if (DB::table($table)->where('academic_period_id', $period->id)->exists()) {
                $used[] = $label;
            }
        }

        return $used;
    }

    public function semesterLabel(string $semester): string
    {
        return $semester === 'odd' ? 'Ganjil' : 'Genap';
    }

    private function assertUnique(int $studyProgramId, string $name, string $semester, ?int $ignoreId = null): void
    {
        $exists = AcademicPeriod::query()
            ->where('study_program_id', $studyProgramId)
            ->where('name', $name)
            ->where('semester', $semester)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '<>', $ignoreId))
            ->exists();

        if ($exists) {
            throw new RuleViolationException('Periode dengan nama dan semester itu sudah ada di prodi ini.', [
                new Reason('period_duplicate', "Periode $name semester {$this->semesterLabel($semester)} sudah ada."),
            ]);
        }
    }
}
