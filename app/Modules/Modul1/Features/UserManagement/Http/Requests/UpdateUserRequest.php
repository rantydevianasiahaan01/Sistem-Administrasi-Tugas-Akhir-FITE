<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Requests;

use App\Contracts\Modul1\MasterData\PeriodReader;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** PUT /admin/users/{user}: ubah nama, kelas, prodi. */
final class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('user')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'class' => ['sometimes', 'nullable', 'string', 'max:20'],
            'study_program_id' => ['sometimes', 'required', 'integer', function (string $a, mixed $v, Closure $fail): void {
                $ids = array_map(fn ($p) => $p->id, app(PeriodReader::class)->studyPrograms(false));
                if (! in_array((int) $v, $ids, true)) {
                    $fail('Prodi tidak ditemukan.');
                }
            }],
        ];
    }
}
