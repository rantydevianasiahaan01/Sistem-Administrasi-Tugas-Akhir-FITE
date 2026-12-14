<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\MasterData\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST/PUT /academic-periods. Nama tahun akademik "2026/2027". end_date > start_date
 * (juga CHECK di skema). study_program_id hanya dipakai saat membuat; bawaan = prodi akun.
 */
final class PeriodRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public static function rulesFor(bool $creating): array
    {
        return array_filter([
            'study_program_id' => $creating ? ['sometimes', 'integer', 'exists:study_programs,id'] : null,
            'name' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', 'in:odd,even'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after:start_date'],
        ]);
    }

    /** @return array<string, string> */
    public static function messagesFor(): array
    {
        return [
            'name.regex' => 'Nama periode berformat tahun akademik, mis. 2026/2027.',
            'semester.in' => 'Semester harus ganjil (odd) atau genap (even).',
            'end_date.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ];
    }

    /** @return array<string, string> */
    public static function attributesFor(): array
    {
        return [
            'study_program_id' => 'prodi', 'name' => 'nama periode', 'semester' => 'semester',
            'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai',
        ];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::rulesFor($this->isMethod('POST'));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return self::messagesFor();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return self::attributesFor();
    }
}
