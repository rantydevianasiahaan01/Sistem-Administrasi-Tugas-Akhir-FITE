<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Unggah dokumen revisi beserta tanggapan per lembar masukan (F09.2 v2.1).
 * Kelengkapan tanggapan terhadap daftar revisi aktif diperiksa RevisionSubmissionService.
 */
final class SubmitRevisionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'note' => ['nullable', 'string'],
            'responses' => ['required', 'array', 'min:1'],
            'responses.*.lecturer_id' => ['required', 'integer', 'distinct'],
            'responses.*.feedback_version' => ['required', 'integer', 'min:1'],
            'responses.*.response' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Dokumen revisi wajib diunggah.',
            'file.mimes' => 'Dokumen revisi harus berformat PDF.',
            'file.max' => 'Ukuran dokumen revisi maksimal 10 MB.',
            'responses.required' => 'Tanggapan untuk setiap lembar masukan wajib diisi.',
            'responses.*.response.required' => 'Tanggapan untuk setiap lembar masukan wajib diisi.',
        ];
    }
}
