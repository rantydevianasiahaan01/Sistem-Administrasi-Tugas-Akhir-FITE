<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Unggah pindaian daftar hadir oleh Ketua Sidang (F08.2 v2.1).
 * Otorisasi "hanya Ketua Sidang / Pembimbing 1" dipasang di Policy.
 */
final class UploadAttendanceSheetRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Berkas daftar hadir wajib diunggah.',
            'file.mimes' => 'Daftar hadir harus berformat PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran berkas daftar hadir maksimal 10 MB.',
        ];
    }
}
