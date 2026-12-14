<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Requests;

/** POST CP/stages (FR-M01-02 AC1, AC3). Nama ganda diperiksa StageService (422). */
final class StoreStageRequest extends ConfigurationEditRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phase' => ['required', 'in:ta_1,ta_2'],
            'mode' => ['required', 'in:approval_chain,timeline_only'],
            'approval_steps' => ['nullable', 'array', 'min:1', 'max:5'],
            'approval_steps.*' => ['in:supervisor,coordinator'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama tahap wajib diisi.',
            'approval_steps.*.in' => 'Langkah approval hanya Pembimbing (supervisor) atau Koordinator (coordinator); tidak ada langkah Kaprodi.',
        ];
    }
}
