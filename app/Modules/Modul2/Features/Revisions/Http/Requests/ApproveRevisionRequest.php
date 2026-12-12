<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /revisions/{revision}/approve (F09.3).
 * Otorisasi menunggu Policy dosen panitia (GroupAccessGate).
 */
final class ApproveRevisionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.max' => 'Catatan persetujuan maksimal 2000 karakter.',
        ];
    }
}
