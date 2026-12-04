<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Registration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * POST /registrations/{registration}/verify (FR-M02-03 AC2–AC4).
 * Body: decision, items[] {eligibility_requirement_id, check_result, needs_fix}, reason.
 * Konsistensi keputusan ↔ checklist diperiksa RegistrationVerificationService.
 */
final class VerifyRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('verify', $this->route('registration'));

        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:eligible,needs_fix,ineligible'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.eligibility_requirement_id' => ['required', 'integer', 'distinct'],
            'items.*.check_result' => ['required', 'in:met,not_met'],
            'items.*.needs_fix' => ['sometimes', 'boolean'],
            'reason' => ['required_unless:decision,eligible', 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.in' => 'Keputusan harus Layak, Perlu perbaikan, atau Tidak layak.',
            'reason.required_unless' => 'Alasan wajib diisi untuk keputusan Perlu perbaikan atau Tidak layak.',
            'items.*.check_result.in' => 'Hasil cek harus Terpenuhi atau Tidak terpenuhi.',
        ];
    }
}
