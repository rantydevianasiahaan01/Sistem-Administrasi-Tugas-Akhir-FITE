<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Data;

/**
 * Kamus program_configurations.parameters (Rancangan Skema Konfigurasi Berversi v2.0 §4,
 * ERD v1.8.1). Bentuk JSON divalidasi di sini karena kolom jsonb tidak memeriksanya.
 * Hanya kunci yang terdaftar yang disimpan (kunci lain dibuang).
 */
final class ParameterRules
{
    /** @return array<string, list<string>> aturan validasi Laravel, prefiks `parameters.` */
    public static function rules(): array
    {
        return [
            'parameters' => ['required', 'array'],
            'parameters.max_group_members' => ['required', 'integer', 'min:1', 'max:10'],
            'parameters.co_supervisor_count' => ['required', 'integer', 'min:0', 'max:1'],
            'parameters.min_guidance' => ['required', 'array'],
            'parameters.min_guidance.count' => ['required', 'integer', 'min:1', 'max:50'],
            'parameters.min_guidance.per' => ['required', 'in:semester,phase'],
            'parameters.min_guidance.semester' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:40'],
            'parameters.lecturer_quota' => ['nullable', 'array'],
            'parameters.lecturer_quota.count' => ['required_with:parameters.lecturer_quota', 'integer', 'min:1', 'max:100'],
            'parameters.lecturer_quota.per' => ['required_with:parameters.lecturer_quota', 'in:student,group'],
            'parameters.inactive_weeks_n' => ['required', 'integer', 'min:1', 'max:22'],
            'parameters.la_frequency' => ['required', 'in:weekly'],
            'parameters.la_deadline' => ['required', 'array'],
            'parameters.la_deadline.day' => ['required', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'parameters.la_deadline.time' => ['required', 'date_format:H:i'],
            'parameters.timeline_weeks' => ['required', 'array'],
            'parameters.timeline_weeks.first' => ['required', 'integer', 'min:0', 'max:1'],
            'parameters.timeline_weeks.last' => ['required', 'integer', 'gt:parameters.timeline_weeks.first', 'max:52'],
            'parameters.extra_window_label' => ['required', 'string', 'max:30'],
            'parameters.group_code_format' => ['required', 'string', 'max:40', 'regex:/\{seq(:\d{2})?\}/'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'parameters.group_code_format.regex' => 'Format kode kelompok wajib memuat {seq} atau {seq:02}, mis. TA{code}-{period}-{seq:02}.',
            'parameters.timeline_weeks.last.gt' => 'Minggu terakhir harus lebih besar dari minggu pertama.',
            'parameters.min_guidance.per.in' => 'Satuan minimum bimbingan: semester atau phase (per fase).',
        ];
    }

    /**
     * Menyisakan kunci yang dikenal saja, dengan tipe yang rapi.
     *
     * @param  array<string, mixed>  $p
     * @return array<string, mixed>
     */
    public static function normalize(array $p): array
    {
        return [
            'max_group_members' => (int) $p['max_group_members'],
            'co_supervisor_count' => (int) $p['co_supervisor_count'],
            'min_guidance' => ['count' => (int) $p['min_guidance']['count'], 'per' => (string) $p['min_guidance']['per']]
                + (isset($p['min_guidance']['semester']) ? ['semester' => (int) $p['min_guidance']['semester']] : []),
            'lecturer_quota' => empty($p['lecturer_quota']) ? null : [
                'count' => (int) $p['lecturer_quota']['count'],
                'per' => (string) $p['lecturer_quota']['per'],
            ],
            'inactive_weeks_n' => (int) $p['inactive_weeks_n'],
            'la_frequency' => 'weekly',
            'la_deadline' => ['day' => (string) $p['la_deadline']['day'], 'time' => (string) $p['la_deadline']['time']],
            'timeline_weeks' => ['first' => (int) $p['timeline_weeks']['first'], 'last' => (int) $p['timeline_weeks']['last']],
            'extra_window_label' => (string) $p['extra_window_label'],
            'group_code_format' => (string) $p['group_code_format'],
        ];
    }
}
