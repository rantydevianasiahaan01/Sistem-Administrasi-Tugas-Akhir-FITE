<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /admin/users/{user}/password-reset (FR-M00-03 AC3–AC4, UC-M00-21). */
final class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('resetPassword', $this->route('user')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'identity_verified' => ['accepted'],
            'identity_type' => ['required', 'in:KTM,KTP,kartu_pegawai'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'identity_verified.accepted' => 'Verifikasi identitas wajib dilakukan.',
            'identity_verified.required' => 'Verifikasi identitas wajib dilakukan.',
            'identity_type.required' => 'Pilih jenis identitas yang diperiksa (KTM, KTP, atau kartu pegawai).',
        ];
    }
}
