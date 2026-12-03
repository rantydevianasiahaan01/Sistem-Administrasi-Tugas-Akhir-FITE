<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Requests;

/** PATCH CP/stages/{stage}/status — nonaktifkan tahap yang sudah dipakai (ERD [D4]). */
final class StageStatusRequest extends ConfigurationEditRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
