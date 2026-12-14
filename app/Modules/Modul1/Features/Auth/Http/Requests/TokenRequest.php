<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /auth/tokens (FR-M00-15 AC1): abilities[] hanya boleh modul1:* dan/atau modul2:*. */
final class TokenRequest extends FormRequest
{
    public const ABILITIES = ['modul1:*', 'modul2:*'];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['required', 'string', 'distinct', Rule::in(self::ABILITIES)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['abilities.*.in' => 'Ability hanya boleh '.implode(' atau ', self::ABILITIES).'.'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'username' => 'username', 'password' => 'kata sandi', 'device_name' => 'nama perangkat',
            'abilities' => 'abilities', 'abilities.*' => 'ability',
        ];
    }
}
