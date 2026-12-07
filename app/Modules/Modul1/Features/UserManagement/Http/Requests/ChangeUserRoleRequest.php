<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Requests;

use App\Modules\Modul1\Features\UserManagement\Data\AccountRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** PUT /admin/users/{user}/role (satu peran global). */
final class ChangeUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('assignRole', $this->route('user')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(AccountRole::keys())],
            'study_program_id' => ['nullable', 'integer', Rule::exists('study_programs', 'id')],
        ];
    }
}
