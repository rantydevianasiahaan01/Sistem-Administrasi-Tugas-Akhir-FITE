<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Assessment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /score-sheets/{scoreSheet}/unlock (F08.8).
 * Otorisasi menunggu Policy Koordinator TA (GroupAccessGate / CoordinatorAccessResolver).
 */
final class UnlockScoreRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pembukaan kunci nilai wajib diisi.',
            'reason.max' => 'Alasan pembukaan kunci nilai maksimal 2000 karakter.',
        ];
    }
}
