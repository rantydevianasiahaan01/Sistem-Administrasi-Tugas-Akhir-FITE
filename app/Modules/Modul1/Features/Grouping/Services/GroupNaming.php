<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Services;

use App\Contracts\Modul1\MasterData\PeriodData;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Grouping\Models\Group;

/**
 * Penamaan kelompok (FR-M03-10; architect.md glosarium "TAIF-1").
 *
 * - Nama: "TA" + kode prodi tanpa jenjang + "-" + nomor urut, mis. S1IF → TAIF-4.
 * - Kode resmi: parameter prodi group_code_format dari snapshot, mis.
 *   TA{code}-{period}-{seq:02} → TAIF-2026/2027-04.
 * - Nomor urut = angka pada nama, unik per prodi-periode (ta_groups_program_period_sequence_unique).
 */
final class GroupNaming
{
    public const DEFAULT_CODE_FORMAT = 'TA{code}-{period}-{seq:02}';

    public function __construct(private readonly PeriodReader $periods) {}

    /** Kode prodi tanpa awalan jenjang: S1IF → IF, D3TK → TK, IF → IF. */
    public function programCode(int $studyProgramId): string
    {
        $code = strtoupper($this->periods->studyProgram($studyProgramId)->code);
        $short = (string) preg_replace('/^[SD]\d(?=[A-Z])/', '', $code);

        return $short !== '' ? $short : $code;
    }

    public function prefix(int $studyProgramId): string
    {
        return 'TA'.$this->programCode($studyProgramId).'-';
    }

    public function nextSequence(int $studyProgramId, int $periodId): int
    {
        return (int) Group::query()
            ->where('study_program_id', $studyProgramId)
            ->where('academic_period_id', $periodId)
            ->max('sequence_number') + 1;
    }

    public function nextName(int $studyProgramId, int $periodId): string
    {
        return $this->prefix($studyProgramId).$this->nextSequence($studyProgramId, $periodId);
    }

    /** Nomor urut dari nama yang sah untuk prodi itu (huruf besar/kecil diabaikan); null = format salah. */
    public function sequenceOf(string $name, int $studyProgramId): ?int
    {
        $pattern = '/^'.preg_quote($this->prefix($studyProgramId), '/').'([1-9]\d{0,3})$/i';

        return preg_match($pattern, trim($name), $m) === 1 ? (int) $m[1] : null;
    }

    public function normalize(string $name): string
    {
        return strtoupper(trim($name));
    }

    public function officialCode(?string $format, int $studyProgramId, PeriodData $period, int $sequence): string
    {
        $format = $format !== null && $format !== '' ? $format : self::DEFAULT_CODE_FORMAT;

        $code = strtr($format, [
            '{code}' => $this->programCode($studyProgramId),
            '{period}' => $period->name,
            '{seq:02}' => str_pad((string) $sequence, 2, '0', STR_PAD_LEFT),
            '{seq}' => (string) $sequence,
        ]);

        return mb_substr($code, 0, 40);
    }
}
