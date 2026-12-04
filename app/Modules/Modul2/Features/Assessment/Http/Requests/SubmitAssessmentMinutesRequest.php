<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /assessment-schedules/{assessmentSchedule}/minutes (F08.6).
 * Otorisasi menunggu Policy Ketua Sidang / Pembimbing 1 (GroupAccessGate).
 */
final class SubmitAssessmentMinutesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decisions' => ['required', 'array', 'min:1'],
            'decisions.*.student_id' => ['required', 'integer', 'min:1'],
            'decisions.*.result_classification_id' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decisions.required' => 'Keputusan hasil per mahasiswa wajib diisi.',
            'decisions.min' => 'Minimal satu keputusan mahasiswa wajib diisi.',
            'decisions.*.student_id.required' => 'ID mahasiswa wajib diisi.',
            'decisions.*.result_classification_id.required' => 'Kategori keputusan wajib dipilih.',
            'notes.max' => 'Catatan berita acara maksimal 5000 karakter.',
        ];
    }
}
