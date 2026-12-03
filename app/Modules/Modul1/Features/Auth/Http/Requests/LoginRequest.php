<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /auth/login (FR-M00-01). */
final class LoginRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['username' => 'username', 'password' => 'kata sandi'];
    }
}
