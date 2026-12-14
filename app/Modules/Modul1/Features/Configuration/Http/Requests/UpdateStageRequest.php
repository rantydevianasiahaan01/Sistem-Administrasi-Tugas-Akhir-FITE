<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Requests;

/** PUT CP/stages/{stage}. */
final class UpdateStageRequest extends ConfigurationEditRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'phase' => ['sometimes', 'required', 'in:ta_1,ta_2'],
            'mode' => ['sometimes', 'required', 'in:approval_chain,timeline_only'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.required' => 'Nama tahap wajib diisi.'];
    }
}
