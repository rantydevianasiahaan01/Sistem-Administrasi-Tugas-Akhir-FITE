<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /admin/users/{user}/coordinator-holders (ERD v1.8.1 coordinator_account_holders). */
final class StoreCoordinatorHolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('user')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'lecturer_id' => ['required', 'integer'],
            'started_at' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
