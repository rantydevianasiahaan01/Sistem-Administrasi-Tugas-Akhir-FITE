<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Services;

use App\Modules\Modul1\Features\Configuration\Data\ParameterRules;
use App\Modules\Modul1\Features\Configuration\Models\ProgramConfiguration;
use Illuminate\Support\Facades\DB;

/**
 * Profil konfigurasi prodi per periode (FR-M01-01, UC-M01-01; T4-34).
 * Perbedaan pedoman antarprodi diisi sebagai data, bukan kode (NFR-22).
 */
final class ProfileService
{
    public function __construct(private readonly ConfigurationVersion $version) {}

    public function find(int $studyProgramId, int $periodId): ?ProgramConfiguration
    {
        return ProgramConfiguration::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->first();
    }

    /**
     * Membuat profil (version = 1) atau mengubahnya. Perubahan nilai menaikkan version;
     * menyimpan nilai yang sama tidak menaikkan version.
     *
     * @param  array<string, mixed>  $parameters  sudah lolos ParameterRules::rules()
     */
    public function save(int $studyProgramId, int $periodId, array $parameters): ProgramConfiguration
    {
        $clean = ParameterRules::normalize($parameters);

        return DB::transaction(function () use ($studyProgramId, $periodId, $clean): ProgramConfiguration {
            $config = ProgramConfiguration::query()
                ->where('study_program_id', $studyProgramId)
                ->where('academic_period_id', $periodId)
                ->lockForUpdate()
                ->first();

            if ($config === null) {
                return ProgramConfiguration::query()->create([
                    'study_program_id' => $studyProgramId,
                    'academic_period_id' => $periodId,
                    'parameters' => $clean,
                    'version' => 1,
                ]);
            }

            if ($config->parameters == $clean) { // perbandingan isi larik, bukan identitas
                return $config;
            }

            $config->parameters = $clean;
            $config->save();
            $this->version->bump($studyProgramId, $periodId);

            return $config->refresh();
        });
    }
}
