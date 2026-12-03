<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\Configuration\Models\ProgramConfiguration;
use Illuminate\Support\Facades\DB;

/**
 * Aturan versi R-16/BR-36: setiap perubahan pada parameters, stages, stage_approval_steps,
 * required_documents, assessment_components, component_assessor_shares, grade_scales, atau
 * result_classifications prodi-periode menaikkan version satu, di transaksi yang sama.
 * Kelompok yang sudah dibentuk tetap memakai ta_groups.config_snapshot miliknya.
 */
final class ConfigurationVersion
{
    /** Dipanggil di dalam DB::transaction milik pemanggil. */
    public function bump(int $studyProgramId, int $periodId): int
    {
        $this->assertInTransaction();

        $config = ProgramConfiguration::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->lockForUpdate()
            ->first();

        if ($config === null) {
            throw self::profileMissing();
        }

        $config->version = $config->version + 1;
        $config->save();

        return $config->version;
    }

    /** @throws RuleViolationException */
    public function assertProfileExists(int $studyProgramId, int $periodId): void
    {
        $exists = ProgramConfiguration::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->exists();

        if (! $exists) {
            throw self::profileMissing();
        }
    }

    public static function profileMissing(): RuleViolationException
    {
        return new RuleViolationException(
            'Profil konfigurasi prodi untuk periode ini belum diisi.',
            [new Reason('config_profile_missing', 'Isi profil konfigurasi prodi (FR-M01-01) lebih dulu.')],
        );
    }

    private function assertInTransaction(): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException('ConfigurationVersion::bump harus dipanggil di dalam transaksi.');
        }
    }
}
