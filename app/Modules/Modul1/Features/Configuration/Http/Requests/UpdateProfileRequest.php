<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Requests;

use App\Modules\Modul1\Features\Configuration\Data\ParameterRules;

/** PUT C/profile (FR-M01-01). period_id opsional; bawaan periode aktif prodi. */
final class UpdateProfileRequest extends ConfigurationEditRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['period_id' => ['nullable', 'integer']] + ParameterRules::rules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ParameterRules::messages();
    }
}
