<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul1\Features\Registration\Models\EligibilityRequirement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Syarat kelayakan per prodi-periode (FR-M01-05; Route API v3 §5 `CP/eligibility-requirements`).
 *
 * - `value_type`: `number` (nilai angka ≥ minimum, mis. SKS, IPK, skor TOEFL), `letter` (nilai huruf
 *   minimal, mis. C), `file_only` (cukup bukti berkas; selalu wajib bukti).
 * - `alternatives` (AC3): pilihan setara, mis. TOEFL ITP ≥ 450 atau IELTS ≥ 5.5; disimpan
 *   `[{name, min_value}]`. Bila ada alternatif, mahasiswa memilih salah satu (`selected_alternative`).
 * - Nama unik per prodi-periode (422). Nonaktifkan untuk periode itu (AC2); hapus 409 bila sudah
 *   dipakai pendaftaran.
 */
final class EligibilityRequirementService
{
    /** Urutan nilai huruf dari terbaik ke terburuk (skala IT Del). */
    public const LETTERS = ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'];

    /** @return Collection<int, EligibilityRequirement> */
    public function list(int $studyProgramId, int $periodId, bool $activeOnly = false): Collection
    {
        return EligibilityRequirement::query()
            ->where('study_program_id', $studyProgramId)->where('academic_period_id', $periodId)
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->orderBy('id')->get();
    }

    /** @param array<string, mixed> $input */
    public function create(int $studyProgramId, int $periodId, array $input): EligibilityRequirement
    {
        $data = $this->validated($input);
        $this->assertNameFree($studyProgramId, $periodId, $data['name']);

        return EligibilityRequirement::query()->create([
            ...$data, 'study_program_id' => $studyProgramId, 'academic_period_id' => $periodId, 'is_active' => true,
        ])->refresh();
    }

    /** @param array<string, mixed> $input */
    public function update(EligibilityRequirement $req, array $input): EligibilityRequirement
    {
        $data = $this->validated(array_merge([
            'name' => $req->name, 'value_type' => $req->value_type, 'min_value' => $req->min_value,
            'alternatives' => $req->alternatives, 'requires_proof' => $req->requires_proof,
        ], $input));
        $this->assertNameFree($req->study_program_id, $req->academic_period_id, $data['name'], $req->id);
        $req->fill($data)->save();

        return $req->refresh();
    }

    /** AC2: nonaktifkan untuk periode itu (pendaftaran baru tidak lagi memuatnya). */
    public function setActive(EligibilityRequirement $req, bool $active): EligibilityRequirement
    {
        $req->forceFill(['is_active' => $active])->save();

        return $req;
    }

    public function delete(EligibilityRequirement $req): void
    {
        try {
            DB::transaction(fn () => $req->delete()); // savepoint: FK gagal tidak membatalkan transaksi luar
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23503') {
                throw new RuleViolationException('Syarat sudah dipakai pendaftaran dan tidak dapat dihapus.', [
                    new Reason('requirement_in_use', 'Nonaktifkan syarat ini untuk periode ini sebagai gantinya.'),
                ]);
            }
            throw $e;
        }
    }

    /**
     * Saran hasil cek otomatis untuk Koordinator (keputusan tetap manual, FR-M02-03).
     *
     * @return 'met'|'not_met'|null null = tidak bisa dinilai otomatis
     */
    public static function suggest(EligibilityRequirement $req, ?string $value, ?string $alternative, bool $hasProof): ?string
    {
        if ($req->requires_proof && ! $hasProof) {
            return 'not_met';
        }
        if ($req->value_type === 'file_only') {
            return $hasProof ? 'met' : 'not_met';
        }
        $min = $req->min_value;
        if ($alternative !== null && $alternative !== '') {
            $alt = collect($req->alternatives ?? [])->firstWhere('name', $alternative);
            $min = $alt['min_value'] ?? $min;
        }
        if ($value === null || $value === '' || $min === null || $min === '') {
            return null;
        }
        if ($req->value_type === 'number') {
            $v = str_replace(',', '.', $value);
            $m = str_replace(',', '.', (string) $min);

            return is_numeric($v) && is_numeric($m) ? ((float) $v >= (float) $m ? 'met' : 'not_met') : null;
        }
        $vi = array_search(strtoupper(trim($value)), self::LETTERS, true);
        $mi = array_search(strtoupper(trim((string) $min)), self::LETTERS, true);

        return $vi === false || $mi === false ? null : ($vi <= $mi ? 'met' : 'not_met');
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function validated(array $input): array
    {
        if (isset($input['alternatives']) && is_array($input['alternatives'])) {
            $input['alternatives'] = array_values(array_map(
                fn ($a) => is_array($a) ? $a : ['name' => (string) $a, 'min_value' => null],
                $input['alternatives'],
            ));
        }
        $type = $input['value_type'] ?? null;
        if ($type === 'letter') { // nilai huruf tidak peka huruf besar/kecil
            if (is_string($input['min_value'] ?? null)) {
                $input['min_value'] = strtoupper(trim($input['min_value']));
            }
            foreach ($input['alternatives'] ?? [] as $i => $a) {
                if (is_string($a['min_value'] ?? null)) {
                    $input['alternatives'][$i]['min_value'] = strtoupper(trim($a['min_value']));
                }
            }
        }
        $minRules = match ($type) {
            'number' => ['required_without:alternatives', 'nullable', 'numeric'],
            'letter' => ['required_without:alternatives', 'nullable', Rule::in(self::LETTERS)],
            default => ['nullable', 'prohibited'],
        };
        $altMin = match ($type) {
            'number' => ['nullable', 'numeric'],
            'letter' => ['nullable', Rule::in(self::LETTERS)],
            default => ['nullable'],
        };

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:150'],
            'value_type' => ['required', Rule::in(['number', 'letter', 'file_only'])],
            'min_value' => $minRules,
            'alternatives' => ['nullable', 'array', 'max:10', Rule::prohibitedIf($type === 'file_only')],
            'alternatives.*.name' => ['required', 'string', 'max:50', 'distinct'],
            'alternatives.*.min_value' => $altMin,
            'requires_proof' => ['sometimes', 'boolean'],
        ], [
            'min_value.required_without' => 'Nilai minimum wajib diisi (atau isi alternatif beserta minimumnya).',
            'min_value.in' => 'Nilai huruf minimum harus salah satu dari: '.implode(', ', self::LETTERS).'.',
            'min_value.prohibited' => 'Syarat bertipe berkas saja tidak memakai nilai minimum.',
            'alternatives.prohibited' => 'Syarat bertipe berkas saja tidak memakai alternatif.',
            'alternatives.*.name.distinct' => 'Nama alternatif tidak boleh ganda.',
        ], [
            'name' => 'nama syarat', 'value_type' => 'tipe nilai', 'min_value' => 'nilai minimum',
            'alternatives' => 'alternatif', 'requires_proof' => 'wajib bukti',
        ])->validate();

        $alts = $data['alternatives'] ?? [];
        if ($type !== 'file_only' && ($data['min_value'] ?? null) === null) {
            foreach ($alts as $i => $a) {
                if (($a['min_value'] ?? null) === null || $a['min_value'] === '') {
                    throw ValidationException::withMessages(["alternatives.$i.min_value" => 'Setiap alternatif wajib punya nilai minimum bila syarat tidak punya minimum umum.']);
                }
            }
        }

        return [
            'name' => trim((string) $data['name']),
            'value_type' => $type,
            'min_value' => $type === 'file_only' || ($data['min_value'] ?? null) === null ? null
                : ($type === 'letter' ? strtoupper((string) $data['min_value']) : (string) $data['min_value']),
            'alternatives' => $alts === [] ? null : array_map(fn ($a) => [
                'name' => trim((string) $a['name']),
                'min_value' => ($a['min_value'] ?? null) === null || $a['min_value'] === '' ? null : (string) $a['min_value'],
            ], array_values($alts)),
            // Berkas saja selalu wajib bukti.
            'requires_proof' => $type === 'file_only' ? true : (bool) ($data['requires_proof'] ?? true),
        ];
    }

    private function assertNameFree(int $programId, int $periodId, string $name, ?int $exceptId = null): void
    {
        $taken = EligibilityRequirement::query()
            ->where('study_program_id', $programId)->where('academic_period_id', $periodId)
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->when($exceptId, fn ($q) => $q->where('id', '<>', $exceptId))
            ->exists();
        if ($taken) {
            throw ValidationException::withMessages(['name' => 'Nama syarat sudah dipakai di periode ini.']);
        }
    }
}
