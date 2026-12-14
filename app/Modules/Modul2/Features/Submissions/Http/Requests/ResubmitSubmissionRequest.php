<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Submissions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /assessment-submissions/{assessmentSubmission}/resubmit (F06.6).
 * Otorisasi menunggu Policy `resubmit` (GroupAccessGate); gate ulang menunggu ReadinessService (F06.2).
 */
final class ResubmitSubmissionRequest extends FormRequest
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
}
