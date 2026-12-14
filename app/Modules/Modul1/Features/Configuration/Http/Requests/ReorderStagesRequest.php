<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Configuration\Http\Requests;

/** PUT CP/stages/order — body stage_ids[] berurutan. */
final class ReorderStagesRequest extends ConfigurationEditRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'stage_ids' => ['required', 'array', 'min:1'],
            'stage_ids.*' => ['integer', 'distinct'],
        ];
    }
}
