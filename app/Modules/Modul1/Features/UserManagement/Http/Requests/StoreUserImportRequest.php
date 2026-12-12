<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/** POST /admin/user-imports: .xlsx atau .csv, maks. 5 MB. */
final class StoreUserImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('import', User::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv', 'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/zip,text/csv,text/plain,application/csv,application/vnd.ms-excel'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['file.extensions' => 'File harus .xlsx atau .csv.'];
    }
}
