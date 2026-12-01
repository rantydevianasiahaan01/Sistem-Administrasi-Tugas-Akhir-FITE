<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /assessment-submissions/{assessmentSubmission}/reject (F06.6).
 * Otorisasi menunggu Policy `decideCurrentStep` (GroupAccessGate).
 */
final class RejectSubmissionRequest extends FormRequest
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
            'note.required' => 'Catatan penolakan wajib diisi.',
            'note.max' => 'Catatan penolakan maksimal 2000 karakter.',
        ];
    }
}
