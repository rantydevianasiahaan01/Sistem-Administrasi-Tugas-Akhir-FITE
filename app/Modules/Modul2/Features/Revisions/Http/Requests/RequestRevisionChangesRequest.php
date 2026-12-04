<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /revisions/{revision}/request-changes (F09.3).
 * Otorisasi menunggu Policy dosen panitia (GroupAccessGate).
 */
final class RequestRevisionChangesRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Catatan pengembalian revisi wajib diisi.',
            'note.max' => 'Catatan pengembalian revisi maksimal 2000 karakter.',
        ];
    }
}
