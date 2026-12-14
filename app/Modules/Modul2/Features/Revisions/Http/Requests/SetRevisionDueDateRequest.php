<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Penetapan atau perubahan tenggat revisi oleh Ketua Sidang (F09.4 v2.1).
 * Otorisasi "hanya Ketua Sidang / Pembimbing 1" dipasang di Policy.
 */
final class SetRevisionDueDateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'due_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'due_date.required' => 'Tanggal tenggat revisi wajib diisi.',
            'due_date.date_format' => 'Format tanggal tenggat harus YYYY-MM-DD.',
            'note.max' => 'Catatan perubahan tenggat maksimal 500 karakter.',
        ];
    }
}
