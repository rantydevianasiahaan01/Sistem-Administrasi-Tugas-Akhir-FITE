<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Requests;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Data\AccountRole;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /admin/users (FR-M00-03). Template tanpa email; akun Koordinator wajib punya prodi. */
final class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['username' => trim((string) $this->input('username'))]); // huruf besar/kecil dipertahankan
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => [
                'required', 'string', 'regex:/^[A-Za-z0-9._-]{3,30}$/',
                function (string $attr, mixed $value, Closure $fail): void {
                    if (User::query()->where('username', $value)->exists()) {
                        $fail('Username sudah terdaftar.');
                    }
                },
            ],
            'role' => ['required', Rule::in(AccountRole::keys())],
            'study_program_id' => [
                Rule::requiredIf(fn () => $this->input('role') !== 'baaf'),
                Rule::prohibitedIf(fn () => $this->input('role') === 'baaf'),
                'nullable', 'integer', $this->studyProgramExists(),
            ],
            'class' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'username.regex' => 'Username 3–30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.',
            'study_program_id.required' => 'Prodi wajib diisi untuk akun Mahasiswa, Dosen, dan Koordinator TA.',
            'study_program_id.prohibited' => 'Akun BAAF tingkat fakultas, tanpa prodi.',
        ];
    }

    private function studyProgramExists(): Closure
    {
        return function (string $attr, mixed $value, Closure $fail): void {
            if ($value === null) {
                return;
            }
            $ids = array_map(fn ($p) => $p->id, app(PeriodReader::class)->studyPrograms(false));
            if (! in_array((int) $value, $ids, true)) {
                $fail('Prodi tidak ditemukan.');
            }
        };
    }
}
