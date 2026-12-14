<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Requests;

/** PUT CP/stages/{stage}/approval-steps (FR-M01-02 AC2, UC-M01-04). */
final class ApprovalStepsRequest extends ConfigurationEditRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'steps' => ['required', 'array', 'min:1', 'max:5'],
            'steps.*' => ['required', 'in:supervisor,coordinator'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'steps.required' => 'Rantai approval wajib diisi minimal satu langkah.',
            'steps.*.in' => 'Langkah approval hanya Pembimbing (supervisor) atau Koordinator (coordinator).',
        ];
    }
}
