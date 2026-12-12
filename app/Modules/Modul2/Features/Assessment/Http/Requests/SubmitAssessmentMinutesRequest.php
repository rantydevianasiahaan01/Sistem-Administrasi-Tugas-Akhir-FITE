<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Http\Requests;

use App\Modules\Modul2\Features\Assessment\Data\AssessmentOutcome;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Unggah berita acara dan keputusan hasil sidang oleh Ketua Sidang (F08.6 v2.1).
 * Otorisasi "hanya Ketua Sidang / Pembimbing 1" dipasang di Policy.
 */
final class SubmitAssessmentMinutesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'minutes_number' => ['required', 'string', 'max:80'],
            'outcome' => ['required', 'string', Rule::enum(AssessmentOutcome::class)],
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'minutes_number.required' => 'Nomor berita acara wajib diisi.',
            'minutes_number.max' => 'Nomor berita acara maksimal 80 karakter.',
            'outcome.required' => 'Keputusan hasil sidang wajib dipilih.',
            'outcome.enum' => 'Keputusan hasil sidang tidak dikenal.',
            'file.required' => 'Berkas PDF berita acara wajib diunggah.',
            'file.mimes' => 'Berita acara harus berformat PDF.',
            'file.max' => 'Ukuran berkas berita acara maksimal 10 MB.',
        ];
    }
}
